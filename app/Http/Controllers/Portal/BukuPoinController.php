<?php

namespace App\Http\Controllers\Portal;

use App\Exports\BukuPoinWorkbookExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\KolaborasiOrtu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuPoinController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canModule('restitusi', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Catatan Restitusi.');
        $data = $this->buildReportData($request);

        $records = $data['records'];
        $searchQ = mb_strtolower(trim((string) $request->query('q', '')));
        if ($searchQ !== '') {
            $records = $records->filter(function ($row) use ($searchQ): bool {
                $haystack = implode(' ', [
                    (string) ($row->siswa?->name ?? ''),
                    (string) ($row->siswa?->nomor_induk ?? ''),
                    (string) ($row->kelas?->nama ?? ''),
                    (string) ($row->judul ?? ''),
                    (string) ($row->keterangan ?? ''),
                    (string) ($row->keyakinan_kelas ?? ''),
                    (string) ($row->solusi_komitmen ?? ''),
                    (string) ($row->kategori_masalah ?? ''),
                    (string) ($row->pencatat?->name ?? ''),
                ]);

                return str_contains(mb_strtolower($haystack), $searchQ);
            })->values();
        }

        $allowedPerPage = [10, 15, 25, 50, 100];
        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 25;
        }
        $currentPage = max(1, (int) $request->query('page', 1));
        $data['records'] = new LengthAwarePaginator(
            $records->forPage($currentPage, $perPage)->values(),
            $records->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('portal.buku-poin', $data);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->canModule('restitusi', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor Catatan Restitusi.');
        $data = $this->buildReportData($request);
        $periode = Carbon::parse($data['filters']['dari'])->translatedFormat('d M Y')
            .' s/d '
            .Carbon::parse($data['filters']['sampai'])->translatedFormat('d M Y');

        $meta = [
            'school_name' => (string) CbtSetting::get('school_name', config('app.name')),
            'school_address' => (string) CbtSetting::get('school_address', '-'),
            'academic_year' => (string) CbtSetting::get('academic_year', '2026/2027'),
            'semester' => (string) CbtSetting::get('semester', 'Ganjil'),
            'headmaster_name' => (string) CbtSetting::get('headmaster_name', '-'),
            'headmaster_nip' => (string) CbtSetting::get('headmaster_nip', '-'),
            'periode' => $periode,
        ];

        $filename = 'buku-catatan-poin-restitusi-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new BukuPoinWorkbookExport($data['records'], $data['kolaborasiList'], $meta),
            $filename
        );
    }

    public function cetakRestitusi(Request $request, CatatanPoinSiswa $catatanPoin): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->canModule('restitusi', 'read') && (
                $user->isAdmin()
                || $user->isBk()
                || $user->isKesiswaan()
                || $user->role === 'waka_akademik'
                || $user->role === 'kepala_sekolah'
                || $user->isWaliKelas()
                || $catatanPoin->pencatat_id === $user->id
            ),
            403
        );

        $catatanPoin->load(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name,nomor_induk']);

        return view('print.lembar-restitusi', [
            'record' => $catatanPoin,
        ]);
    }

    public function cetakRekapIndividu(Request $request, User $siswa): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->canModule('restitusi', 'read') && (
                $user->isAdmin()
                || $user->isBk()
                || $user->isKesiswaan()
                || $user->role === 'waka_akademik'
                || $user->role === 'kepala_sekolah'
                || $user->isWaliKelas()
                || $user->role === 'guru'
            ),
            403
        );
        abort_unless($siswa->role === 'siswa', 404);

        $isWaliOnly = $user->isWaliKelas() && ! $user->isAdmin() && ! $user->isKesiswaan() && $user->role !== 'waka_akademik' && $user->role !== 'kepala_sekolah' && ! $user->isBk();
        if ($isWaliOnly && ! $user->waliKelasOf()->where('id', $siswa->kelas_id)->exists()) {
            abort(403, 'Anda hanya dapat mencetak rekap siswa di kelas perwalian Anda.');
        }

        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');
        $siswa->load('kelas:id,nama');

        $records = CatatanPoinSiswa::query()
            ->with(['kelas:id,nama', 'pencatat:id,name'])
            ->where('siswa_id', $siswa->id)
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $kolaborasiList = KolaborasiOrtu::query()
            ->with('pencatat:id,name')
            ->where('siswa_id', $siswa->id)
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $periodeLabel = ($dari !== '' || $sampai !== '')
            ? trim(($dari !== '' ? Carbon::parse($dari)->translatedFormat('d M Y') : 'Awal').' s/d '.($sampai !== '' ? Carbon::parse($sampai)->translatedFormat('d M Y') : 'Sekarang'))
            : 'Semua Periode';

        return view('print.rekap-restitusi-individu', [
            'siswa' => $siswa,
            'records' => $records,
            'kolaborasiList' => $kolaborasiList,
            'periodeLabel' => $periodeLabel,
            'printedBy' => $user,
            'stats' => [
                'total' => $records->count(),
                'apresiasi' => $records->where('jenis', 'reward')->count(),
                'selesai' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'selesai')->count(),
                'dalam_pemantauan' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'dalam_pemantauan')->count(),
                'perlu_tindak_lanjut' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'perlu_tindak_lanjut')->count(),
                'kolaborasi' => $kolaborasiList->count(),
            ],
        ]);
    }

    public function cetakRekapKelas(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && $user->canModule('restitusi', 'read') && (
                $user->isAdmin()
                || $user->isBk()
                || $user->isKesiswaan()
                || $user->role === 'waka_akademik'
                || $user->role === 'kepala_sekolah'
                || $user->isWaliKelas()
                || $user->role === 'guru'
            ),
            403
        );

        $data = $this->buildReportData($request);
        $kelasId = $data['filters']['kelas_id'];
        $selectedKelas = $kelasId !== '' && ctype_digit($kelasId)
            ? Kelas::with('waliKelas:id,name,nomor_induk')->find((int) $kelasId)
            : null;

        $dari = $data['filters']['dari'];
        $sampai = $data['filters']['sampai'];
        $periodeLabel = Carbon::parse($dari)->translatedFormat('d M Y').' s/d '.Carbon::parse($sampai)->translatedFormat('d M Y');

        return view('print.rekap-restitusi-kelas', [
            'selectedKelas' => $selectedKelas,
            'kelasLabel' => $selectedKelas ? $selectedKelas->nama : 'Semua Kelas',
            'periodeLabel' => $periodeLabel,
            'records' => $data['records'],
            'kolaborasiList' => $data['kolaborasiList'],
            'stats' => $data['restitusiStats'],
            'schoolName' => (string) CbtSetting::get('school_name', config('app.name')),
            'headmasterName' => (string) CbtSetting::get('headmaster_name', '-'),
            'headmasterNip' => (string) CbtSetting::get('headmaster_nip', '-'),
            'printedBy' => $user,
        ]);
    }

    public function destroy(Request $request, CatatanPoinSiswa $catatanPoin): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isAdmin() && $user->canModule('restitusi', 'delete'), 403);

        $siswaNama = $catatanPoin->siswa?->name ?? 'Siswa';
        $judul = $catatanPoin->judul;
        $jenis = $catatanPoin->jenis;
        $id = $catatanPoin->id;
        $catatanPoin->delete();

        AuditLog::record(
            'poin.deleted',
            "Menghapus catatan {$jenis} \"{$judul}\" milik siswa {$siswaNama}",
            'catatan_poin_siswa',
            $id
        );

        return back()->with('success', "Catatan poin {$siswaNama} berhasil dihapus.");
    }

    public function saveEvaluasi(Request $request, CatatanPoinSiswa $catatanPoin): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->canModule('evaluasi_pimpinan', 'create') || $user->canModule('evaluasi_pimpinan', 'update')),
            403,
            'Peran Anda tidak memiliki izin memberi evaluasi pimpinan.'
        );

        $validated = $request->validate([
            'evaluasi_pimpinan' => ['required', 'string', 'max:1500'],
        ]);

        $catatanPoin->load('siswa:id,name');
        $catatanPoin->update([
            'evaluasi_pimpinan' => trim($validated['evaluasi_pimpinan']),
            'evaluasi_by' => $user->id,
            'evaluasi_at' => now(),
        ]);

        $siswaNama = $catatanPoin->siswa?->name ?? 'Siswa';
        AuditLog::record(
            'restitusi.evaluated',
            "Memberi evaluasi pimpinan pada catatan restitusi siswa {$siswaNama} (\"{$catatanPoin->judul}\")",
            'catatan_poin_siswa',
            $catatanPoin->id
        );

        return back()->with('success', "Evaluasi pimpinan untuk {$siswaNama} berhasil disimpan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $user = $request->user();
        $isWaliOnly = $user && $user->isWaliKelas() && ! $user->isAdmin() && ! $user->isKesiswaan() && $user->role !== 'waka_akademik' && $user->role !== 'kepala_sekolah';

        $kelasQuery = Kelas::orderBy('tingkat')->orderBy('nama');
        if ($isWaliOnly) {
            $allowedIds = $user->waliKelasOf()->pluck('id')->all();
            $kelasQuery->whereIn('id', $allowedIds);
        }
        $kelasList = $kelasQuery->get(['id', 'nama']);
        $allowedKelasIds = $kelasList->pluck('id')->all();

        $kelasId = $request->query('kelas_id', '');
        $jenis = (string) $request->query('jenis', '');
        $statusRestitusi = (string) $request->query('status_restitusi', '');
        $kategoriMasalah = (string) $request->query('kategori_masalah', '');
        $tingkatKasus = (string) $request->query('tingkat_kasus', '');
        $search = trim((string) $request->query('search', ''));
        $dari = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $sampai = (string) $request->query('sampai', now()->toDateString());

        $baseQuery = CatatanPoinSiswa::query()
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name', 'evaluasiBy:id,name'])
            ->when($isWaliOnly, fn ($q) => $q->whereIn('kelas_id', $allowedKelasIds))
            ->when($kelasId !== '' && ctype_digit((string) $kelasId), fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when(in_array($statusRestitusi, ['selesai', 'dalam_pemantauan', 'perlu_tindak_lanjut'], true), fn ($q) => $q->where('status_restitusi', $statusRestitusi))
            ->when(in_array($jenis, ['pelanggaran', 'reward'], true), fn ($q) => $q->where('jenis', $jenis))
            ->when($kategoriMasalah !== '', fn ($q) => $q->where('kategori_masalah', $kategoriMasalah))
            ->when(in_array($tingkatKasus, ['ringan', 'sedang', 'berat'], true), fn ($q) => $q->where('tingkat_kasus', $tingkatKasus))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($search !== '', function ($q) use ($search) {
                $s = '%'.$search.'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('judul', 'like', $s)
                        ->orWhere('keterangan', 'like', $s)
                        ->orWhere('keyakinan_kelas', 'like', $s)
                        ->orWhere('solusi_komitmen', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            });

        $records = (clone $baseQuery)->orderByDesc('tanggal')->orderByDesc('id')->get();
        $thresholds = CatatanPoinSiswa::thresholds();

        $kolaborasiList = KolaborasiOrtu::query()
            ->with(['siswa:id,name,nomor_induk', 'kelas:id,nama', 'pencatat:id,name'])
            ->when($isWaliOnly, fn ($q) => $q->whereIn('kelas_id', $allowedKelasIds))
            ->when($kelasId !== '' && ctype_digit((string) $kelasId), fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($search !== '', function ($q) use ($search) {
                $s = '%'.$search.'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('poin_diskusi', 'like', $s)
                        ->orWhere('kesepakatan', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $restitusiStats = [
            'total' => $records->count(),
            'apresiasi' => $records->where('jenis', 'reward')->count(),
            'selesai' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'selesai')->count(),
            'dalam_pemantauan' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'dalam_pemantauan')->count(),
            'perlu_tindak_lanjut' => $records->where('jenis', 'pelanggaran')->where('status_restitusi', 'perlu_tindak_lanjut')->count(),
            'kolaborasi' => $kolaborasiList->count(),
        ];

        $rekapSiswa = (clone $baseQuery)
            ->select(
                'siswa_id',
                DB::raw("SUM(CASE WHEN jenis = 'pelanggaran' THEN poin ELSE 0 END) as total_pelanggaran"),
                DB::raw("SUM(CASE WHEN jenis = 'reward' THEN poin ELSE 0 END) as total_reward"),
                DB::raw('COUNT(*) as jumlah_catatan')
            )
            ->groupBy('siswa_id')
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'siswa.kelas:id,nama'])
            ->orderByDesc('total_pelanggaran')
            ->get()
            ->map(function ($row) use ($thresholds) {
                $pel = (int) $row->total_pelanggaran;
                $rew = (int) $row->total_reward;
                $row->skor_bersih = $rew - $pel;
                $row->warning = CatatanPoinSiswa::resolveWarningLevel($pel, $thresholds);

                return $row;
            });

        $layout = match (true) {
            $user?->isAdmin() => 'layouts.admin',
            $user?->role === 'waka_akademik', $user?->role === 'kepala_sekolah', $user?->isKesiswaan(), $isWaliOnly => 'layouts.portal',
            default => 'layouts.guru',
        };

        $portalTitle = match (true) {
            $user?->isAdmin() => 'Catatan Restitusi',
            $user?->role === 'kepala_sekolah' => 'Portal Kepala Sekolah',
            $user?->role === 'waka_akademik' => 'Portal Waka Akademik',
            $user?->isKesiswaan() => 'Portal Kesiswaan',
            $isWaliOnly => 'Portal Wali Kelas',
            default => 'Catatan Restitusi',
        };

        $navLinks = match (true) {
            $user?->role === 'kepala_sekolah' => array_values(array_filter([
                ['label' => 'Dashboard KS', 'url' => route('portal.kepala-sekolah'), 'active' => false],
                $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('portal.kepala-sekolah.restitusi'), 'active' => true] : null,
            ])),
            $user?->role === 'waka_akademik' => array_values(array_filter([
                ['label' => 'Dashboard Waka', 'url' => route('waka.dashboard'), 'active' => false],
                $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('waka.rekap-absen'), 'active' => false] : null,
                $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('waka.buku-poin'), 'active' => true] : null,
            ])),
            $user?->isKesiswaan() => array_values(array_filter([
                $user->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('kesiswaan.leger-rapor'), 'active' => false] : null,
                $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('kesiswaan.rekap-absen'), 'active' => false] : null,
                $user->canModule('bk_konseling', 'read') ? ['label' => 'Catatan BK', 'url' => route('kesiswaan.catatan-bk'), 'active' => false] : null,
                $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => true] : null,
            ])),
            $isWaliOnly => array_values(array_filter([
                ['label' => 'Dashboard', 'url' => route('wali-kelas.dashboard'), 'active' => false],
                $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('wali-kelas.rekap-murni'), 'active' => false] : null,
                $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('wali-kelas.leger-rapor'), 'active' => false] : null,
                $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('wali-kelas.rekap-semester'), 'active' => false] : null,
                $user?->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah', 'url' => route('wali-kelas.nilai-ijazah'), 'active' => false] : null,
                $user?->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('wali-kelas.rapor-karakter'), 'active' => false] : null,
                $user?->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('wali-kelas.rekap-absen'), 'active' => false] : null,
                $user?->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('wali-kelas.buku-poin'), 'active' => true] : null,
            ])),
            default => [],
        };

        $exportRouteName = match (true) {
            $user?->isAdmin() => 'admin.buku-poin.export',
            $user?->role === 'kepala_sekolah' => 'portal.kepala-sekolah.restitusi.export',
            $user?->role === 'waka_akademik' => 'waka.buku-poin.export',
            $user?->isKesiswaan() => 'kesiswaan.buku-poin.export',
            default => 'wali-kelas.buku-poin.export',
        };

        return [
            'layout' => $layout,
            'portalTitle' => $portalTitle,
            'navLinks' => $navLinks,
            'exportRouteName' => $exportRouteName,
            'schoolName' => (string) CbtSetting::get('school_name', config('app.name')),
            'kelasList' => $kelasList,
            'records' => $records,
            'kolaborasiList' => $kolaborasiList,
            'restitusiStats' => $restitusiStats,
            'rekapSiswa' => $rekapSiswa,
            'thresholds' => $thresholds,
            'filters' => [
                'kelas_id' => (string) $kelasId,
                'jenis' => $jenis,
                'status_restitusi' => $statusRestitusi,
                'kategori_masalah' => $kategoriMasalah,
                'tingkat_kasus' => $tingkatKasus,
                'search' => $search,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            'isAdmin' => (bool) $user?->isAdmin(),
            'canEvaluate' => (bool) ($user && ($user->role === 'kepala_sekolah' || $user->isKesiswaan() || $user->isAdmin())),
        ];
    }
}
