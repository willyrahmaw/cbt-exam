<?php

namespace App\Http\Controllers\Portal;

use App\Exports\SimpleArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AbsensiPiketDetail;
use App\Models\AbsensiPiketHarian;
use App\Models\CatatanBk;
use App\Models\Kelas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KesiswaanAndAbsenController extends Controller
{
    public function rekapAbsen(Request $request): View
    {
        $scope = $this->resolveAbsenScope($request);
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $data = $this->buildMonthlyRecap($kelas, $bulan);

        return view('portal.presensi.rekap-absen', [
            ...$scope,
            'selectedKelas' => $kelas,
            'bulan' => $bulan,
            'bulanLabel' => Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y'),
            'dates' => $data['dates'],
            'rows' => $data['rows'],
            'activeTab' => 'rekap-absen',
        ]);
    }

    public function exportAbsenCsv(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveAbsenScope($request);
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $data = $this->buildMonthlyRecap($kelas, $bulan);
        $filename = 'rekap-absen-'.str_replace(' ', '-', strtolower($kelas->nama)).'-'.$bulan.'.xlsx';

        $header = ['No', 'NIS', 'Nama Siswa', 'JK'];
        foreach ($data['dates'] as $dateInfo) {
            $header[] = $dateInfo['day'];
        }
        $header[] = 'S';
        $header[] = 'I';
        $header[] = 'A';

        $rows = [];
        foreach ($data['rows'] as $row) {
            $line = [$row['no'], $row['nomor_induk'], $row['name'], $row['jk']];
            foreach ($data['dates'] as $dateInfo) {
                $line[] = $row['symbols'][$dateInfo['date']] ?? '';
            }
            $line[] = $row['S'];
            $line[] = $row['I'];
            $line[] = $row['A'];
            $rows[] = $line;
        }

        return Excel::download(new SimpleArrayExport($header, $rows, 'Absen '.$kelas->nama), $filename);
    }

    public function catatanBk(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, ['kesiswaan', 'admin'], true), 403);

        $routeName = (string) $request->route()?->getName();
        $isAdminRoute = str_starts_with($routeName, 'admin.');

        $filterKelasId = (string) $request->query('kelas_id', '');
        $filterKategori = (string) $request->query('kategori', '');
        $filterStatus = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $records = CatatanBk::with(['siswa:id,name,nomor_induk', 'kelas:id,nama', 'guruBk:id,name'])
            ->where('tampil_di_kesiswaan', true)
            ->when($filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $filterKelasId))
            ->when($filterKategori !== '', fn ($q) => $q->where('kategori', $filterKategori))
            ->when($filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('permasalahan', 'like', $term)
                        ->orWhere('tindak_lanjut', 'like', $term)
                        ->orWhereHas('siswa', fn ($s) => $s->where('name', 'like', $term)->orWhere('nomor_induk', 'like', $term));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('portal.kesiswaan.catatan-bk', [
            'layout' => $isAdminRoute ? 'layouts.admin' : 'layouts.portal',
            'portalTitle' => $isAdminRoute ? 'Catatan Konseling BK' : 'Kesiswaan',
            'portalSubtitle' => $user->name.' • Catatan Bimbingan Konseling',
            'routePrefix' => $isAdminRoute ? 'admin.akademik' : 'kesiswaan',
            'navLinks' => $isAdminRoute ? [] : $this->buildKesiswaanNav($routeName),
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'records' => $records,
            'filterKelasId' => $filterKelasId,
            'filterKategori' => $filterKategori,
            'filterStatus' => $filterStatus,
            'search' => $search,
            'jenisOptions' => CatatanBk::JENIS_LAYANAN_OPTIONS,
            'kategoriOptions' => CatatanBk::KATEGORI_OPTIONS,
            'statusOptions' => CatatanBk::STATUS_OPTIONS,
        ]);
    }

    /**
     * @return array{dates: array<int, array{date: string, day: string}>, rows: array<int, array<string, mixed>>}
     */
    private function buildMonthlyRecap(Kelas $kelas, string $bulan): array
    {
        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'nis', 'jenis_kelamin']);

        $headers = AbsensiPiketHarian::with('details:id,absensi_piket_harian_id,siswa_id,status')
            ->where('kelas_id', $kelas->id)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tanggal')
            ->get();

        $dates = [];
        $matrix = [];

        foreach ($headers as $header) {
            /** @var AbsensiPiketHarian $header */
            $dateStr = $header->tanggal->toDateString();
            $dates[] = [
                'date' => $dateStr,
                'day' => $header->tanggal->format('d'),
            ];
            foreach ($header->details as $detail) {
                /** @var AbsensiPiketDetail $detail */
                $matrix[(int) $detail->siswa_id][$dateStr] = $detail->status;
            }
        }

        $rows = [];
        foreach ($students->values() as $idx => $student) {
            /** @var User $student */
            $symbols = [];
            $countS = 0;
            $countI = 0;
            $countA = 0;

            foreach ($dates as $dateInfo) {
                $status = $matrix[$student->id][$dateInfo['date']] ?? '';
                $symbols[$dateInfo['date']] = $status !== '' ? AbsensiPiketDetail::printSymbol($status) : '';

                if ($status === 'S') {
                    $countS++;
                } elseif ($status === 'I') {
                    $countI++;
                } elseif ($status === 'A') {
                    $countA++;
                }
            }

            $rows[] = [
                'no' => $idx + 1,
                'nomor_induk' => $student->nis ?: ($student->nomor_induk ?: '-'),
                'name' => $student->name,
                'jk' => $student->jenis_kelamin ?: '-',
                'symbols' => $symbols,
                'S' => $countS,
                'I' => $countI,
                'A' => $countA,
            ];
        }

        return [
            'dates' => $dates,
            'rows' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveAbsenScope(Request $request): array
    {
        $user = $request->user();
        $routeName = (string) $request->route()?->getName();

        if (str_starts_with($routeName, 'admin.')) {
            abort_unless($user && $user->role === 'admin', 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.admin',
                'routePrefix' => 'admin.akademik',
                'exportRoute' => 'admin.akademik.export-absen',
                'filterRoute' => 'admin.akademik.rekap-absen',
                'portalTitle' => 'Rekap Absen Harian',
                'portalSubtitle' => $user->name.' • Data dari Absen Piket',
                'kelasList' => $kelasList,
                'navLinks' => [],
            ];
        }

        if (str_starts_with($routeName, 'bk.')) {
            abort_unless($user && (in_array($user->role, ['bk', 'admin'], true) || $user->isBk()), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'routePrefix' => 'bk',
                'exportRoute' => 'bk.export-absen',
                'filterRoute' => 'bk.rekap-absen',
                'portalTitle' => 'Bimbingan Konseling (BK)',
                'portalSubtitle' => $user->name.' • Rekap Kehadiran '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => [
                    ['label' => 'Catatan Konseling', 'url' => route('bk.dashboard'), 'active' => false],
                    ['label' => 'Rekap Kehadiran', 'url' => route('bk.rekap-absen'), 'active' => true],
                    ['label' => 'Nilai Rapor', 'url' => route('bk.leger-rapor'), 'active' => false],
                ],
            ];
        }

        if (str_starts_with($routeName, 'kesiswaan.')) {
            abort_unless($user && in_array($user->role, ['kesiswaan', 'admin'], true), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'routePrefix' => 'kesiswaan',
                'exportRoute' => 'kesiswaan.export-absen',
                'filterRoute' => 'kesiswaan.rekap-absen',
                'portalTitle' => 'Kesiswaan',
                'portalSubtitle' => $user->name.' • Akses Penuh '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => $this->buildKesiswaanNav($routeName),
            ];
        }

        if (str_starts_with($routeName, 'guru.')) {
            abort_unless($user && in_array($user->role, ['guru', 'admin'], true), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.guru',
                'routePrefix' => 'guru',
                'exportRoute' => 'guru.export-absen',
                'filterRoute' => 'guru.rekap-absen',
                'portalTitle' => 'Rekap Absen Harian',
                'portalSubtitle' => $user->name.' • Sumber Data Guru Piket',
                'kelasList' => $kelasList,
                'navLinks' => [],
            ];
        }

        abort_unless($user && in_array($user->role, ['wali_kelas', 'guru'], true), 403);
        $kelasList = Kelas::where('wali_kelas_id', $user->id)->orderBy('tingkat')->orderBy('nama')->get();
        if ($kelasList->isEmpty()) {
            abort(403, 'Akun Anda belum ditugaskan sebagai Wali Kelas pada kelas manapun.');
        }

        return [
            'layout' => 'layouts.portal',
            'routePrefix' => 'wali-kelas',
            'exportRoute' => 'wali-kelas.export-absen',
            'filterRoute' => 'wali-kelas.rekap-absen',
            'portalTitle' => 'Wali Kelas',
            'portalSubtitle' => $user->name.' • Kelas '.$kelasList->pluck('nama')->implode(', '),
            'kelasList' => $kelasList,
            'navLinks' => [
                ['label' => 'Dashboard', 'url' => route('wali-kelas.dashboard'), 'active' => false],
                ['label' => 'Nilai Murni', 'url' => route('wali-kelas.rekap-murni'), 'active' => false],
                ['label' => 'Leger Rapor', 'url' => route('wali-kelas.leger-rapor'), 'active' => false],
                ['label' => 'Rapor Sem 1-6', 'url' => route('wali-kelas.rekap-semester'), 'active' => false],
                ['label' => 'Nilai Ijazah', 'url' => route('wali-kelas.nilai-ijazah'), 'active' => false],
                ['label' => 'Rapor Karakter', 'url' => route('wali-kelas.rapor-karakter'), 'active' => false],
                ['label' => 'Rekap Absen', 'url' => route('wali-kelas.rekap-absen'), 'active' => true],
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildKesiswaanNav(string $currentRoute): array
    {
        return [
            ['label' => 'Nilai Rapor Global', 'url' => route('kesiswaan.leger-rapor'), 'active' => $currentRoute === 'kesiswaan.leger-rapor'],
            ['label' => 'Rekap Kehadiran', 'url' => route('kesiswaan.rekap-absen'), 'active' => $currentRoute === 'kesiswaan.rekap-absen'],
            ['label' => 'Catatan BK', 'url' => route('kesiswaan.catatan-bk'), 'active' => $currentRoute === 'kesiswaan.catatan-bk'],
            ['label' => 'Input Absen Piket', 'url' => route('guru.piket'), 'active' => false],
        ];
    }

    /**
     * @param  Collection<int, Kelas>  $kelasList
     */
    private function resolveSelectedKelas(Request $request, Collection $kelasList): Kelas
    {
        $requestedId = (int) $request->query('kelas_id');
        if ($requestedId > 0) {
            $found = $kelasList->firstWhere('id', $requestedId);
            if ($found) {
                return $found;
            }
        }

        return $kelasList->firstOrFail();
    }
}
