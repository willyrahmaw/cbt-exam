<?php

namespace App\Http\Controllers\Portal;

use App\Exports\SimpleArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuPoinController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('portal.buku-poin', $data);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $data = $this->buildReportData($request);

        $rows = [];
        foreach ($data['records'] as $idx => $row) {
            $rows[] = [
                $idx + 1,
                $row->tanggal?->format('Y-m-d') ?? '-',
                $row->siswa?->name ?? '-',
                $row->siswa?->nomor_induk ?: '-',
                $row->kelas?->nama ?? '-',
                $row->jenis === 'reward' ? 'Reward' : 'Pelanggaran',
                $row->judul,
                $row->jenis === 'reward' ? $row->poin : -$row->poin,
                $row->keterangan ?? '-',
                $row->pencatat?->name ?? '-',
                CatatanPoinSiswa::STATUS_OPTIONS[$row->status] ?? $row->status,
            ];
        }

        $filename = 'buku-poin-siswa-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new SimpleArrayExport(
                ['No', 'Tanggal', 'Nama Siswa', 'NIS', 'Kelas', 'Jenis', 'Uraian', 'Poin (+/-)', 'Keterangan', 'Pencatat', 'Status'],
                $rows,
                'Buku Poin'
            ),
            $filename
        );
    }

    public function destroy(Request $request, CatatanPoinSiswa $catatanPoin): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isAdmin(), 403);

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

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $user = $request->user();
        $isWaliOnly = $user && $user->isWaliKelas() && ! $user->isAdmin() && ! $user->isKesiswaan() && $user->role !== 'waka_akademik';

        $kelasQuery = Kelas::orderBy('tingkat')->orderBy('nama');
        if ($isWaliOnly) {
            $allowedIds = $user->waliKelasOf()->pluck('id')->all();
            $kelasQuery->whereIn('id', $allowedIds);
        }
        $kelasList = $kelasQuery->get(['id', 'nama']);
        $allowedKelasIds = $kelasList->pluck('id')->all();

        $kelasId = $request->query('kelas_id', '');
        $jenis = (string) $request->query('jenis', '');
        $search = trim((string) $request->query('search', ''));
        $dari = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $sampai = (string) $request->query('sampai', now()->toDateString());

        $baseQuery = CatatanPoinSiswa::query()
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name'])
            ->when($isWaliOnly, fn ($q) => $q->whereIn('kelas_id', $allowedKelasIds))
            ->when($kelasId !== '' && ctype_digit((string) $kelasId), fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when(in_array($jenis, ['pelanggaran', 'reward'], true), fn ($q) => $q->where('jenis', $jenis))
            ->when($dari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($search !== '', function ($q) use ($search) {
                $s = '%'.$search.'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('judul', 'like', $s)
                        ->orWhere('keterangan', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            });

        $records = (clone $baseQuery)->orderByDesc('tanggal')->orderByDesc('id')->get();
        $thresholds = CatatanPoinSiswa::thresholds();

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
            $user?->role === 'waka_akademik', $user?->isKesiswaan(), $isWaliOnly => 'layouts.portal',
            default => 'layouts.guru',
        };

        $portalTitle = match (true) {
            $user?->isAdmin() => 'Buku Poin Siswa',
            $user?->role === 'waka_akademik' => 'Portal Waka Akademik',
            $user?->isKesiswaan() => 'Portal Kesiswaan',
            $isWaliOnly => 'Portal Wali Kelas',
            default => 'Buku Poin Siswa',
        };

        $navLinks = match (true) {
            $user?->role === 'waka_akademik' => [
                ['label' => 'Dashboard Waka', 'url' => route('waka.dashboard'), 'active' => false],
                ['label' => 'Rekap Absen', 'url' => route('waka.rekap-absen'), 'active' => false],
                ['label' => 'Buku Poin Siswa', 'url' => route('waka.buku-poin'), 'active' => true],
            ],
            $user?->isKesiswaan() => [
                ['label' => 'Leger Rapor', 'url' => route('kesiswaan.leger-rapor'), 'active' => false],
                ['label' => 'Rekap Absen', 'url' => route('kesiswaan.rekap-absen'), 'active' => false],
                ['label' => 'Catatan BK', 'url' => route('kesiswaan.catatan-bk'), 'active' => false],
                ['label' => 'Buku Poin Siswa', 'url' => route('kesiswaan.buku-poin'), 'active' => true],
            ],
            $isWaliOnly => [
                ['label' => 'Dashboard Wali Kelas', 'url' => route('wali-kelas.dashboard'), 'active' => false],
                ['label' => 'Rekap Absen', 'url' => route('wali-kelas.rekap-absen'), 'active' => false],
                ['label' => 'Buku Poin Kelas', 'url' => route('wali-kelas.buku-poin'), 'active' => true],
            ],
            default => [],
        };

        $exportRouteName = match (true) {
            $user?->isAdmin() => 'admin.buku-poin.export',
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
            'rekapSiswa' => $rekapSiswa,
            'thresholds' => $thresholds,
            'filters' => [
                'kelas_id' => (string) $kelasId,
                'jenis' => $jenis,
                'search' => $search,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            'isAdmin' => (bool) $user?->isAdmin(),
        ];
    }
}
