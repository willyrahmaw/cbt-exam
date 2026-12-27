<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CatatanBk;
use App\Models\CbtSetting;
use App\Models\SuratBk;
use App\Models\User;
use App\Services\NomorSuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BkSuratController extends Controller
{
    public function show(Request $request, CatatanBk $catatanBk): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || $user->isBk()) && $user->canModule('bk_konseling', 'read'),
            403,
            'Hanya Guru BK / Admin dengan izin akses BK yang dapat membuka surat BK.'
        );

        $catatanBk->load(['siswa.kelas', 'kelas', 'guruBk', 'surats']);
        $savedSurats = $catatanBk->surats;

        $requestedSuratId = (int) $request->query('surat_id', 0);
        $activeSurat = $requestedSuratId > 0
            ? $savedSurats->firstWhere('id', $requestedSuratId)
            : ($request->query('new') ? null : $savedSurats->first());

        $defaultTempat = (string) (CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: ''));
        $defaultJenis = $activeSurat?->jenis_surat
            ?? ((string) $request->query('jenis_surat', 'panggilan_ortu'));

        if (! array_key_exists($defaultJenis, SuratBk::JENIS_OPTIONS)) {
            $defaultJenis = 'panggilan_ortu';
        }

        $queryNomor = trim((string) $request->query('nomor_surat', ''));
        $suggestedNomor = (! $activeSurat && $queryNomor === '')
            ? app(NomorSuratService::class)->suggest(NomorSuratService::DOC_BK)
            : '';

        $form = [
            'surat_id' => $activeSurat?->id,
            'jenis_surat' => $defaultJenis,
            'nomor_surat' => (string) ($activeSurat?->nomor_surat ?? ($queryNomor !== '' ? $queryNomor : $suggestedNomor)),
            'tempat_surat' => (string) ($activeSurat?->tempat_surat ?? $defaultTempat),
            'tanggal_surat' => $activeSurat?->tanggal_surat?->toDateString() ?? now()->toDateString(),
            'level_sp' => (string) ($activeSurat?->level_sp ?? 'SP 1'),
            'hari_tanggal_temu' => (string) ($activeSurat?->hari_tanggal_temu ?? now()->addDays(2)->translatedFormat('l, d F Y')),
            'waktu_temu' => (string) ($activeSurat?->waktu_temu ?? '08.30 WIB s/d selesai'),
            'tempat_temu' => (string) ($activeSurat?->tempat_temu ?? 'Ruang Bimbingan Konseling (BK)'),
            'menghadap' => (string) ($activeSurat?->menghadap ?? ($catatanBk->guruBk?->name ?? $user->name).' (Guru BK)'),
            'isi_alasan' => (string) ($activeSurat?->isi_alasan ?? trim($catatanBk->permasalahan.($catatanBk->tindak_lanjut ? "\nTindak lanjut: ".$catatanBk->tindak_lanjut : ''))),
        ];

        return view('print.bk-surat', [
            'catatanBk' => $catatanBk,
            'activeSurat' => $activeSurat,
            'savedSurats' => $savedSurats,
            'form' => $form,
            'jenisOptions' => SuratBk::JENIS_OPTIONS,
            'spOptions' => SuratBk::SP_OPTIONS,
            'headmasterName' => (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'headmasterNip' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan'),
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    public function store(Request $request, CatatanBk $catatanBk): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $requiredAction = (int) $request->input('surat_id', 0) > 0 ? 'update' : 'create';
        abort_unless(
            $user && ($user->isAdmin() || $user->isBk()) && $user->canModule('bk_konseling', $requiredAction),
            403,
            'Hanya Guru BK / Admin dengan izin simpan yang dapat menyimpan surat BK.'
        );

        $validated = $request->validate([
            'surat_id' => ['nullable', 'integer'],
            'jenis_surat' => ['required', 'in:'.implode(',', array_keys(SuratBk::JENIS_OPTIONS))],
            'nomor_surat' => ['nullable', 'string', 'max:120'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'level_sp' => ['nullable', 'in:'.implode(',', array_keys(SuratBk::SP_OPTIONS))],
            'hari_tanggal_temu' => ['nullable', 'string', 'max:120'],
            'waktu_temu' => ['nullable', 'string', 'max:60'],
            'tempat_temu' => ['nullable', 'string', 'max:150'],
            'menghadap' => ['nullable', 'string', 'max:150'],
            'isi_alasan' => ['nullable', 'string'],
        ]);

        $payload = [
            'catatan_bk_id' => $catatanBk->id,
            'siswa_id' => $catatanBk->siswa_id,
            'guru_bk_id' => $user->id,
            'jenis_surat' => $validated['jenis_surat'],
            'nomor_surat' => trim((string) ($validated['nomor_surat'] ?? '')) ?: null,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? '')) ?: null,
            'tanggal_surat' => $validated['tanggal_surat'],
            'level_sp' => $validated['jenis_surat'] === 'peringatan' ? ($validated['level_sp'] ?? 'SP 1') : null,
            'hari_tanggal_temu' => trim((string) ($validated['hari_tanggal_temu'] ?? '')) ?: null,
            'waktu_temu' => trim((string) ($validated['waktu_temu'] ?? '')) ?: null,
            'tempat_temu' => trim((string) ($validated['tempat_temu'] ?? '')) ?: null,
            'menghadap' => trim((string) ($validated['menghadap'] ?? '')) ?: null,
            'isi_alasan' => trim((string) ($validated['isi_alasan'] ?? '')) ?: null,
        ];

        $existingId = (int) ($validated['surat_id'] ?? 0);
        $nomorSuratService = app(NomorSuratService::class);
        $suratDate = Carbon::parse($validated['tanggal_surat']);

        if ($existingId > 0) {
            $surat = SuratBk::where('catatan_bk_id', $catatanBk->id)->findOrFail($existingId);
            $surat->update($payload);
        } else {
            if ($payload['nomor_surat'] === null && $nomorSuratService->isEnabled(NomorSuratService::DOC_BK)) {
                $payload['nomor_surat'] = $nomorSuratService->consumeNext(NomorSuratService::DOC_BK, $suratDate);
            } elseif ($payload['nomor_surat'] !== null) {
                $nomorSuratService->advanceIfMatches(NomorSuratService::DOC_BK, $payload['nomor_surat'], $suratDate);
            }

            $surat = SuratBk::create($payload);
        }

        $siswaNama = $catatanBk->siswa?->name ?? "Siswa #{$catatanBk->siswa_id}";

        AuditLog::record(
            'bk.surat_saved',
            'Menyimpan '.(SuratBk::JENIS_OPTIONS[$surat->jenis_surat] ?? $surat->jenis_surat)." untuk siswa {$siswaNama}".($surat->nomor_surat ? " (No: {$surat->nomor_surat})" : ''),
            'surat_bk',
            $surat->id
        );

        $redirectParams = [
            'catatanBk' => $catatanBk->id,
            'surat_id' => $surat->id,
        ];
        if ($request->input('action') === 'save_and_print') {
            $redirectParams['autoprint'] = 1;
        }

        return redirect()
            ->route('guru.bk.surat', $redirectParams)
            ->with('success', 'Surat BK berhasil disimpan ke arsip.');
    }
}
