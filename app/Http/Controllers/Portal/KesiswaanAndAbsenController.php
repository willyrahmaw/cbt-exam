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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KesiswaanAndAbsenController extends Controller
{
    public function rekapAbsen(Request $request): View
    {
        $scope = $this->resolveAbsenScope($request);
        abort_unless($request->user()?->canModule('absen_piket', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rekap Absen Piket.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        $semester = $request->query('semester') === 'genap' ? 'genap' : 'ganjil';
        $tahun = (int) $request->query('tahun', now()->year);

        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = now()->year;
        }

        if ($mode === 'semester') {
            $semesterData = $this->buildSemesterRecap($kelas, $semester, $tahun);
            $filteredRows = $this->filterRowsBySearch($request, $semesterData['rows'], ['name', 'nomor_induk', 'jk']);
            $paginatedRows = $this->paginateRows($request, $filteredRows, 25);

            return view('portal.presensi.rekap-absen', [
                ...$scope,
                'mode' => 'semester',
                'selectedKelas' => $kelas,
                'bulan' => $bulan,
                'bulanLabel' => $semesterData['periodLabel'],
                'semester' => $semester,
                'tahun' => $tahun,
                'dates' => [],
                'months' => $semesterData['months'],
                'rows' => $paginatedRows,
                'activeTab' => 'rekap-absen',
            ]);
        }

        $data = $this->buildMonthlyRecap($kelas, $bulan);
        $filteredRows = $this->filterRowsBySearch($request, $data['rows'], ['name', 'nomor_induk', 'jk']);
        $paginatedRows = $this->paginateRows($request, $filteredRows, 25);

        return view('portal.presensi.rekap-absen', [
            ...$scope,
            'mode' => 'bulanan',
            'selectedKelas' => $kelas,
            'bulan' => $bulan,
            'bulanLabel' => Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y'),
            'semester' => $semester,
            'tahun' => $tahun,
            'dates' => $data['dates'],
            'months' => [],
            'rows' => $paginatedRows,
            'activeTab' => 'rekap-absen',
        ]);
    }

    public function exportAbsenCsv(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveAbsenScope($request);
        abort_unless($request->user()?->canModule('absen_piket', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor Rekap Absen Piket.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';

        if ($mode === 'semester') {
            $semester = $request->query('semester') === 'genap' ? 'genap' : 'ganjil';
            $tahun = (int) $request->query('tahun', now()->year);
            if ($tahun < 2020 || $tahun > 2100) {
                $tahun = now()->year;
            }

            $data = $this->buildSemesterRecap($kelas, $semester, $tahun);
            $filename = 'rekap-absen-semester-'.$semester.'-'.$tahun.'-'.str_replace(' ', '-', strtolower($kelas->nama)).'.xlsx';

            $header = ['No', 'NIS', 'Nama Siswa', 'JK'];
            foreach ($data['months'] as $m) {
                $header[] = $m['label'].' (S)';
                $header[] = $m['label'].' (I)';
                $header[] = $m['label'].' (A)';
            }
            $header[] = 'Total S';
            $header[] = 'Total I';
            $header[] = 'Total A';

            $rows = [];
            foreach ($data['rows'] as $row) {
                $line = [$row['no'], $row['nomor_induk'], $row['name'], $row['jk']];
                foreach ($data['months'] as $m) {
                    $mStats = $row['monthly'][$m['key']] ?? ['S' => 0, 'I' => 0, 'A' => 0];
                    $line[] = $mStats['S'];
                    $line[] = $mStats['I'];
                    $line[] = $mStats['A'];
                }
                $line[] = $row['S'];
                $line[] = $row['I'];
                $line[] = $row['A'];
                $rows[] = $line;
            }

            return Excel::download(new SimpleArrayExport($header, $rows, 'Absen Sem '.$kelas->nama), $filename);
        }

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
        abort_unless(
            $user && ($user->isAdmin() || $user->isKesiswaan()) && $user->canModule('bk_konseling', 'read'),
            403,
            'Peran Anda tidak memiliki izin melihat Catatan BK.'
        );

        $routeName = (string) $request->route()?->getName();
        $isAdminRoute = str_starts_with($routeName, 'admin.');

        $filterKelasId = (string) $request->query('kelas_id', '');
        $filterKategori = (string) $request->query('kategori', '');
        $filterStatus = (string) $request->query('status', '');
        $filterDari = (string) $request->query('dari', '');
        $filterSampai = (string) $request->query('sampai', '');
        $search = trim((string) $request->query('q', ''));

        $records = CatatanBk::with(['siswa:id,name,nomor_induk', 'kelas:id,nama', 'guruBk:id,name'])
            ->where('tampil_di_kesiswaan', true)
            ->when($filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $filterKelasId))
            ->when($filterKategori !== '', fn ($q) => $q->where('kategori', $filterKategori))
            ->when($filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
            ->when($filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $filterDari))
            ->when($filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $filterSampai))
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
            ->paginate($this->resolvePerPage($request, 25))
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
            'filterDari' => $filterDari,
            'filterSampai' => $filterSampai,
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
     * @return array{periodLabel: string, months: array<int, array{key: string, label: string}>, rows: array<int, array<string, mixed>>}
     */
    private function buildSemesterRecap(Kelas $kelas, string $semester, int $tahun): array
    {
        $startMonth = $semester === 'genap' ? 1 : 7;
        $endMonth = $semester === 'genap' ? 6 : 12;

        $months = [];
        for ($m = $startMonth; $m <= $endMonth; $m++) {
            $date = Carbon::create($tahun, $m, 1);
            $months[] = [
                'key' => $date->format('Y-m'),
                'label' => $date->translatedFormat('M Y'),
            ];
        }

        $rangeStart = Carbon::create($tahun, $startMonth, 1)->startOfMonth()->toDateString();
        $rangeEnd = Carbon::create($tahun, $endMonth, 1)->endOfMonth()->toDateString();

        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'nis', 'jenis_kelamin']);

        $headers = AbsensiPiketHarian::with('details:id,absensi_piket_harian_id,siswa_id,status')
            ->where('kelas_id', $kelas->id)
            ->whereBetween('tanggal', [$rangeStart, $rangeEnd])
            ->get();

        $monthlyCounts = [];
        foreach ($headers as $header) {
            /** @var AbsensiPiketHarian $header */
            $monthKey = $header->tanggal->format('Y-m');
            foreach ($header->details as $detail) {
                /** @var AbsensiPiketDetail $detail */
                $sid = (int) $detail->siswa_id;
                if (! isset($monthlyCounts[$sid][$monthKey])) {
                    $monthlyCounts[$sid][$monthKey] = ['S' => 0, 'I' => 0, 'A' => 0];
                }
                if (in_array($detail->status, ['S', 'I', 'A'], true)) {
                    $monthlyCounts[$sid][$monthKey][$detail->status]++;
                }
            }
        }

        $rows = [];
        foreach ($students->values() as $idx => $student) {
            /** @var User $student */
            $perMonth = [];
            $totalS = 0;
            $totalI = 0;
            $totalA = 0;

            foreach ($months as $monthInfo) {
                $counts = $monthlyCounts[$student->id][$monthInfo['key']] ?? ['S' => 0, 'I' => 0, 'A' => 0];
                $perMonth[$monthInfo['key']] = $counts;
                $totalS += $counts['S'];
                $totalI += $counts['I'];
                $totalA += $counts['A'];
            }

            $rows[] = [
                'no' => $idx + 1,
                'nomor_induk' => $student->nis ?: ($student->nomor_induk ?: '-'),
                'name' => $student->name,
                'jk' => $student->jenis_kelamin ?: '-',
                'monthly' => $perMonth,
                'S' => $totalS,
                'I' => $totalI,
                'A' => $totalA,
            ];
        }

        $periodLabel = ($semester === 'genap' ? 'Semester Genap (Jan–Jun ' : 'Semester Ganjil (Jul–Des ').$tahun.')';

        return [
            'periodLabel' => $periodLabel,
            'months' => $months,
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

        if (str_starts_with($routeName, 'waka.')) {
            abort_unless($user && ($user->isAdmin() || $user->isWakaAkademik()), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'routePrefix' => 'waka',
                'exportRoute' => 'waka.export-absen',
                'filterRoute' => 'waka.rekap-absen',
                'portalTitle' => 'Waka Akademik & Kurikulum',
                'portalSubtitle' => $user->name.' • Akses Penuh '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => array_values(array_filter([
                    ['label' => 'Dashboard', 'url' => route('waka.dashboard'), 'active' => false],
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('waka.rekap-murni'), 'active' => false] : null,
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('waka.leger-rapor'), 'active' => false] : null,
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('waka.rekap-semester'), 'active' => false] : null,
                    $user->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah', 'url' => route('waka.nilai-ijazah'), 'active' => false] : null,
                    $user->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('waka.rapor-karakter'), 'active' => false] : null,
                    $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('waka.rekap-absen'), 'active' => true] : null,
                    $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('waka.buku-poin'), 'active' => false] : null,
                ])),
            ];
        }

        if (str_starts_with($routeName, 'kesiswaan.')) {
            abort_unless($user && ($user->isAdmin() || $user->isKesiswaan()), 403);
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
            'navLinks' => array_values(array_filter([
                ['label' => 'Dashboard', 'url' => route('wali-kelas.dashboard'), 'active' => false],
                $user->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('wali-kelas.rekap-murni'), 'active' => false] : null,
                $user->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('wali-kelas.leger-rapor'), 'active' => false] : null,
                $user->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('wali-kelas.rekap-semester'), 'active' => false] : null,
                $user->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah', 'url' => route('wali-kelas.nilai-ijazah'), 'active' => false] : null,
                $user->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('wali-kelas.rapor-karakter'), 'active' => false] : null,
                $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('wali-kelas.rekap-absen'), 'active' => true] : null,
                $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('wali-kelas.buku-poin'), 'active' => false] : null,
            ])),
        ];
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildKesiswaanNav(string $currentRoute): array
    {
        $user = request()->user();

        return array_values(array_filter([
            $user?->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Rapor Global', 'url' => route('kesiswaan.leger-rapor'), 'active' => $currentRoute === 'kesiswaan.leger-rapor'] : null,
            $user?->canModule('absen_piket', 'read') ? ['label' => 'Rekap Kehadiran', 'url' => route('kesiswaan.rekap-absen'), 'active' => $currentRoute === 'kesiswaan.rekap-absen'] : null,
            $user?->canModule('bk_konseling', 'read') ? ['label' => 'Catatan BK', 'url' => route('kesiswaan.catatan-bk'), 'active' => $currentRoute === 'kesiswaan.catatan-bk'] : null,
            $user?->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => $currentRoute === 'kesiswaan.buku-poin'] : null,
            $user?->canModule('absen_piket', 'read') ? ['label' => 'Input Absen Piket', 'url' => route('guru.piket'), 'active' => false] : null,
            $user?->canManagePemilos() ? ['label' => 'E-Voting OSIS (Pemilos)', 'url' => route('evoting.panitia'), 'active' => false] : null,
        ]));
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

    private function resolvePerPage(Request $request, int $defaultPerPage = 25): int
    {
        $allowed = [10, 15, 25, 50, 100];
        $perPage = (int) $request->query('per_page', $defaultPerPage);

        return in_array($perPage, $allowed, true) ? $perPage : $defaultPerPage;
    }

    /**
     * Filter array baris secara case-insensitive berdasarkan parameter ?q=.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $keys
     * @return array<int, array<string, mixed>>
     */
    private function filterRowsBySearch(Request $request, array $rows, array $keys): array
    {
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        if ($search === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($search, $keys): bool {
            foreach ($keys as $key) {
                $val = mb_strtolower((string) ($row[$key] ?? ''));
                if ($val !== '' && str_contains($val, $search)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Paginate array rows dengan opsi DataTables-style: 10, 15, 25, 50, 100.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function paginateRows(Request $request, array $rows, int $defaultPerPage = 25): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($request, $defaultPerPage);
        $currentPage = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            array_slice($rows, ($currentPage - 1) * $perPage, $perPage),
            count($rows),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }
}
