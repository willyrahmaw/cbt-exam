<?php

namespace App\Http\Controllers\Portal;

use App\Exports\SimpleArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\IjazahEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\AcademicRecapService;
use App\Services\AcademicSummaryService;
use App\Services\IjazahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AcademicPortalController extends Controller
{
    public function __construct(
        private readonly AcademicSummaryService $summaryService,
        private readonly AcademicRecapService $recapService,
        private readonly IjazahService $ijazahService,
    ) {}

    public function dashboard(Request $request): View
    {
        $scope = $this->resolveScope($request);
        $summary = $this->summaryService->getExecutiveSummary();
        $classRows = $this->summaryService->getClassPerformanceRows();

        if (! $scope['isWaka']) {
            $allowedIds = $scope['kelasList']->pluck('id')->all();
            $classRows = $classRows->whereIn('kelas_id', $allowedIds)->values();
        }

        return view('portal.academic.dashboard', [
            ...$scope,
            'summary' => $summary,
            'classRows' => $classRows,
            'warnings' => $scope['isWaka'] ? $this->summaryService->getEarlyWarnings() : ['low_score_classes' => [], 'high_violation_classes' => []],
            'analytics' => $scope['isWaka'] ? $this->summaryService->getAdminWakaAnalytics() : null,
            'activeTab' => 'dashboard',
        ]);
    }

    public function rekapMurni(Request $request): View
    {
        return $this->renderMatrix($request, 'na_sas', 'rekap-murni', 'Rekap Nilai Murni Semua Mapel (ASAS / ASAT)');
    }

    public function legerRapor(Request $request): View
    {
        return $this->renderMatrix($request, 'nilai_rapor', 'leger-rapor', 'Leger Nilai Rapor Semua Mapel');
    }

    public function exportMatrixCsv(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat/mengekspor Rekap Nilai.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $metric = $request->query('metric') === 'nilai_rapor' ? 'nilai_rapor' : 'na_sas';
        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $matrix = $this->recapService->getClassMatrix($kelas->id, $semester, $tahun, $metric);
        $filename = ($metric === 'nilai_rapor' ? 'leger-rapor-' : 'rekap-nilai-murni-').str_replace(' ', '-', strtolower($kelas->nama)).'.xlsx';

        $header = ['No', 'NIS', 'No. Peserta', 'Nama Siswa'];
        foreach ($matrix['mapels'] as $m) {
            $header[] = $m->nama;
        }
        $header[] = 'Jumlah';
        $header[] = 'Rata-rata';
        $header[] = 'Peringkat';

        $rows = [];
        foreach ($matrix['rows'] as $r) {
            $line = [$r['no'], $r['nomor_induk'], $r['nomor_peserta'], $r['name']];
            foreach ($matrix['mapels'] as $m) {
                $line[] = $r['scores'][$m->id] ?? '';
            }
            $line[] = $r['sum'] ?? '';
            $line[] = $r['avg'] ?? '';
            $line[] = $r['rank'] ?? '';
            $rows[] = $line;
        }

        return Excel::download(new SimpleArrayExport($header, $rows, ($metric === 'nilai_rapor' ? 'Leger ' : 'Murni ').$kelas->nama), $filename);
    }

    public function rekapSemester(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rapor Semester 1–6.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $selectedMapelId = (int) ($request->query('mapel_id') ?: ($mapels->first()?->id ?? 0));

        $rows = $selectedMapelId > 0
            ? $this->recapService->getSemester1To6ByMapel($kelas->id, $selectedMapelId)
            : [];

        return view('portal.academic.rekap-semester', [
            ...$scope,
            'selectedKelas' => $kelas,
            'mapels' => $mapels,
            'selectedMapelId' => $selectedMapelId,
            'rows' => $rows,
            'activeTab' => 'rekap-semester',
        ]);
    }

    public function exportSemesterCsv(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor Rapor Semester 1–6.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mapelId = (int) $request->query('mapel_id');
        $mapel = MataPelajaran::findOrFail($mapelId);
        $rows = $this->recapService->getSemester1To6ByMapel($kelas->id, $mapel->id);

        $filename = 'rekap-sem1-6-'.str_replace(' ', '-', strtolower($kelas->nama.'-'.$mapel->nama)).'.xlsx';
        $header = ['No', 'NIS', 'No. Peserta', 'Nama Siswa', 'Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6', 'Rata-rata NR'];

        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                $r['no'],
                $r['nomor_induk'],
                $r['nomor_peserta'],
                $r['name'],
                $r['semesters'][1] ?? '',
                $r['semesters'][2] ?? '',
                $r['semesters'][3] ?? '',
                $r['semesters'][4] ?? '',
                $r['semesters'][5] ?? '',
                $r['semesters'][6] ?? '',
                $r['nr_rata'] ?? '',
            ];
        }

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Sem 1-6 '.$kelas->nama), $filename);
    }

    public function nilaiIjazah(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('nilai_ijazah', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Nilai Ijazah.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $mode = $request->query('mode') === 'detail' ? 'detail' : 'leger';
        $selectedMapelId = (int) ($request->query('mapel_id') ?: ($mapels->first()?->id ?? 0));
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $matrix = $mode === 'leger'
            ? $this->ijazahService->getClassIjazahMatrix($kelas->id, $tahun)
            : ['mapels' => $mapels, 'rows' => []];

        $rows = $mode === 'detail' && $selectedMapelId > 0
            ? $this->ijazahService->getRows($kelas->id, $selectedMapelId, $tahun)
            : [];

        $ujians = $mode === 'detail' && $scope['canEditIjazah'] && $selectedMapelId > 0
            ? Ujian::where('mata_pelajaran_id', $selectedMapelId)->latest('id')->get(['id', 'judul'])
            : collect();

        return view('portal.academic.nilai-ijazah', [
            ...$scope,
            'selectedKelas' => $kelas,
            'mode' => $mode,
            'mapels' => $mapels,
            'selectedMapelId' => $selectedMapelId,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'matrixRows' => $matrix['rows'],
            'rows' => $rows,
            'ujians' => $ujians,
            'activeTab' => 'nilai-ijazah',
        ]);
    }

    public function pullIjazahNr(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $user = $request->user();
        abort_unless($scope['canEditIjazah'] && $user->canModule('nilai_ijazah', 'create'), 403, 'Peran Anda tidak memiliki izin Create/Tarik pada Nilai Ijazah.');

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:30'],
        ]);

        $count = $this->ijazahService->pullNrFromRapor(
            (int) $validated['kelas_id'],
            (int) $validated['mata_pelajaran_id'],
            $validated['tahun_pelajaran'],
            (int) $request->user()->id
        );

        return back()->with('success', "Berhasil menarik Nilai Rapor Sem 1–6 untuk {$count} siswa.");
    }

    public function pullIjazahUtCbt(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $user = $request->user();
        abort_unless($scope['canEditIjazah'] && $user->canModule('nilai_ijazah', 'create'), 403, 'Peran Anda tidak memiliki izin Create/Tarik pada Nilai Ijazah.');

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'ujian_id' => ['required', 'integer', 'exists:ujian,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:30'],
        ]);

        $count = $this->ijazahService->pullUtFromCbt(
            (int) $validated['kelas_id'],
            (int) $validated['mata_pelajaran_id'],
            (int) $validated['ujian_id'],
            $validated['tahun_pelajaran'],
            (int) $request->user()->id
        );

        return back()->with('success', "Berhasil menarik nilai Ujian Tulis dari CBT untuk {$count} siswa.");
    }

    public function saveIjazah(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $user = $request->user();
        abort_unless($scope['canEditIjazah'] && $user->canModule('nilai_ijazah', 'update'), 403, 'Peran Anda tidak memiliki izin Update pada Nilai Ijazah.');

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:30'],
            'entries' => ['required', 'array'],
        ]);

        $this->ijazahService->saveEntries(
            (int) $validated['kelas_id'],
            (int) $validated['mata_pelajaran_id'],
            $validated['tahun_pelajaran'],
            $validated['entries'],
            (int) $request->user()->id
        );

        $kelasNama = Kelas::whereKey((int) $validated['kelas_id'])->value('nama') ?? 'Kelas';
        $mapelNama = MataPelajaran::whereKey((int) $validated['mata_pelajaran_id'])->value('nama') ?? 'Mapel';

        AuditLog::record(
            'ijazah.update',
            "Memperbarui Nilai Ijazah kelas {$kelasNama} mapel {$mapelNama} ({$validated['tahun_pelajaran']})",
            'kelas',
            (int) $validated['kelas_id'],
            ['mapel_id' => (int) $validated['mata_pelajaran_id'], 'tahun_pelajaran' => $validated['tahun_pelajaran'], 'count' => count($validated['entries'])]
        );

        return back()->with('success', 'Nilai Ijazah berhasil disimpan dan dihitung otomatis.');
    }

    public function exportIjazahCsv(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('nilai_ijazah', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor Nilai Ijazah.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $mapelId = (int) $request->query('mapel_id', 0);

        if ($mapelId <= 0 || $request->query('mode') === 'leger') {
            $matrix = $this->ijazahService->getClassIjazahMatrix($kelas->id, $tahun);
            $filename = 'rekap-nilai-ijazah-'.str_replace(' ', '-', strtolower($kelas->nama)).'.xlsx';

            $header = ['No', 'NIS', 'No. Peserta', 'Nama Siswa'];
            foreach ($matrix['mapels'] as $m) {
                $header[] = $m->nama;
            }
            $header[] = 'Jumlah';
            $header[] = 'Rata-rata NI';
            $header[] = 'Rank';

            $exportRows = [];
            foreach ($matrix['rows'] as $r) {
                $line = [$r['no'], $r['nomor_induk'], $r['nomor_peserta'], $r['name']];
                foreach ($matrix['mapels'] as $m) {
                    $line[] = $r['scores'][$m->id] ?? '';
                }
                $line[] = $r['sum'] ?? '';
                $line[] = $r['avg'] ?? '';
                $line[] = $r['rank'] ?? '';
                $exportRows[] = $line;
            }

            return Excel::download(new SimpleArrayExport($header, $exportRows, 'Ijazah '.$kelas->nama), $filename);
        }

        $mapel = MataPelajaran::findOrFail($mapelId);
        $rows = $this->ijazahService->getRows($kelas->id, $mapel->id, $tahun);
        $filename = 'nilai-ijazah-'.str_replace(' ', '-', strtolower($kelas->nama.'-'.$mapel->nama)).'.xlsx';
        $header = ['No', 'NIS', 'No. Peserta', 'Nama Siswa', 'S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'NR (60%)', 'UT', 'UP', 'AS (40%)', 'Nilai Ijazah (NI)'];

        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                $r['no'],
                $r['nomor_induk'],
                $r['nomor_peserta'],
                $r['name'],
                $r['nr_sem_1'] ?? '',
                $r['nr_sem_2'] ?? '',
                $r['nr_sem_3'] ?? '',
                $r['nr_sem_4'] ?? '',
                $r['nr_sem_5'] ?? '',
                $r['nr_sem_6'] ?? '',
                $r['nr_rata'] ?? '',
                $r['ut_score'] ?? '',
                $r['has_praktik'] ? ($r['up_score'] ?? '') : '-',
                $r['as_score'] ?? '',
                $r['nilai_ijazah'] ?? '',
            ];
        }

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Ijazah '.$kelas->nama), $filename);
    }

    public function raporKarakter(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rapor_karakter', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rapor Karakter.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $reports = $this->summaryService->getCharacterReports($kelas->id, 150);

        return view('portal.academic.rapor-karakter', [
            ...$scope,
            'selectedKelas' => $kelas,
            'reports' => $reports,
            'activeTab' => 'rapor-karakter',
            'printLeftRole' => 'Waka Kesiswaan',
            'printLeftName' => User::where('role', 'waka_akademik')->where('is_active', true)->value('name') ?: 'Waka Kesiswaan',
            'printLeftNip' => User::where('role', 'waka_akademik')->where('is_active', true)->value('nomor_induk') ?: '-',
        ]);
    }

    public function cetakSkl(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('nilai_ijazah', 'read'), 403, 'Peran Anda tidak memiliki izin mencetak SKL.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $siswaId = (int) $request->query('siswa_id', 0);

        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->where('is_active', true)
            ->when($siswaId > 0, fn ($q) => $q->whereKey($siswaId))
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'nomor_induk', 'nomor_peserta', 'agama']);

        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode', 'agama']);

        $entriesBySiswa = IjazahEntry::where('kelas_id', $kelas->id)
            ->where('tahun_pelajaran', $tahun)
            ->whereIn('siswa_id', $students->pluck('id')->all())
            ->get(['siswa_id', 'mata_pelajaran_id', 'nilai_ijazah'])
            ->groupBy('siswa_id');

        $sklItems = $this->buildSklItems($students, $mapels, $entriesBySiswa);

        return view('print.skl', [
            'kelas' => $kelas,
            'tahunPelajaran' => $tahun,
            'sklItems' => $sklItems,
            'schoolName' => CbtSetting::get('school_name', 'SMP Negeri 2 Wonosari'),
            'schoolAksaraJawa' => CbtSetting::get('school_aksara_jawa', ''),
            'schoolAddress' => CbtSetting::get('school_address', 'Jl. Pendidikan No. 123'),
            'schoolPhone' => CbtSetting::get('school_phone', ''),
            'schoolFax' => CbtSetting::get('school_fax', ''),
            'schoolEmail' => CbtSetting::get('school_email', ''),
            'schoolWebsite' => CbtSetting::get('school_website', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'dinasLogo' => CbtSetting::get('dinas_logo') ?: null,
            'headmasterName' => CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'nomorSurat' => trim((string) $request->query('nomor_surat', '')),
            'npsn' => (string) (CbtSetting::get('school_npsn') ?: '-'),
            'kabupaten' => (string) (CbtSetting::get('school_kabupaten') ?: '-'),
            'propinsi' => (string) (CbtSetting::get('school_propinsi') ?: '-'),
            'tanggalLulus' => (string) $request->query('tanggal_lulus', now()->translatedFormat('d F Y')),
            'tempatSurat' => (string) $request->query('tempat_surat', CbtSetting::get('school_kabupaten') ?: ''),
            'nipKepala' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
            'backUrl' => route("{$scope['routePrefix']}.nilai-ijazah", ['kelas_id' => $kelas->id, 'tahun_pelajaran' => $tahun]),
        ]);
    }

    /**
     * @param  Collection<int, mixed>  $students
     * @param  Collection<int, mixed>  $mapels
     * @param  Collection<int|string, mixed>  $entriesBySiswa
     * @return array<int, array{student: User, subjects: array<int, array{nama: string, nilai: float|null}>, average: float|null}>
     */
    private function buildSklItems(Collection $students, Collection $mapels, Collection $entriesBySiswa): array
    {
        $sklItems = [];

        foreach ($students as $student) {
            /** @var User $student */
            $studentEntries = $entriesBySiswa->get($student->id, collect())->keyBy('mata_pelajaran_id');
            $subjectRows = [];
            $validScores = [];

            foreach ($mapels as $mapel) {
                /** @var MataPelajaran $mapel */
                if (! empty($mapel->agama) && ! $student->matchesAgama($mapel->agama)) {
                    continue;
                }
                /** @var IjazahEntry|null $entry */
                $entry = $studentEntries->get($mapel->id);
                $nilai = $entry && $entry->nilai_ijazah !== null ? (float) $entry->nilai_ijazah : null;
                $subjectRows[] = [
                    'nama' => $mapel->nama,
                    'nilai' => $nilai,
                ];
                if ($nilai !== null) {
                    $validScores[] = $nilai;
                }
            }

            $avg = $validScores !== [] ? round(array_sum($validScores) / count($validScores), 2) : null;

            $sklItems[] = [
                'student' => $student,
                'subjects' => $subjectRows,
                'average' => $avg,
            ];
        }

        return $sklItems;
    }

    private function renderMatrix(Request $request, string $metric, string $activeTab, string $pageTitle): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rekap Nilai.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $matrix = $this->recapService->getClassMatrix($kelas->id, $semester, $tahun, $metric);

        return view('portal.academic.rekap-matrix', [
            ...$scope,
            'selectedKelas' => $kelas,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'metric' => $metric,
            'pageTitle' => $pageTitle,
            'mapels' => $matrix['mapels'],
            'rows' => $matrix['rows'],
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function academicYearOptions(string $selectedYear): array
    {
        return CbtSetting::academicYearOptions(array_merge(
            Gradebook::query()->distinct()->pluck('tahun_pelajaran')->all(),
            [$selectedYear],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveScope(Request $request): array
    {
        $user = $request->user();
        $routeName = (string) $request->route()?->getName();

        if (str_starts_with($routeName, 'admin.akademik.')) {
            abort_unless($user->role === 'admin', 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.admin',
                'isWaka' => true,
                'canEditIjazah' => true,
                'routePrefix' => 'admin.akademik',
                'portalTitle' => 'Nilai & Akademik',
                'portalSubtitle' => $user->name.' • Akses Penuh '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => [],
            ];
        }

        if (str_starts_with($routeName, 'kesiswaan.')) {
            abort_unless(in_array($user->role, ['kesiswaan', 'admin'], true), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'isWaka' => true,
                'canEditIjazah' => false,
                'routePrefix' => 'kesiswaan',
                'portalTitle' => 'Kesiswaan',
                'portalSubtitle' => $user->name.' • Akses Penuh '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => array_values(array_filter([
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Rapor Global', 'url' => route('kesiswaan.leger-rapor'), 'active' => $routeName === 'kesiswaan.leger-rapor'] : null,
                    $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Kehadiran', 'url' => route('kesiswaan.rekap-absen'), 'active' => false] : null,
                    $user->canModule('bk_konseling', 'read') ? ['label' => 'Catatan BK', 'url' => route('kesiswaan.catatan-bk'), 'active' => false] : null,
                    $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => $routeName === 'kesiswaan.buku-poin'] : null,
                    $user->canModule('absen_piket', 'read') ? ['label' => 'Input Absen Piket', 'url' => route('guru.piket'), 'active' => false] : null,
                ])),
            ];
        }

        if (str_starts_with($routeName, 'sekretaris.')) {
            abort_unless($user->isAdmin() || $user->isSekretarisAkademik(), 403, 'Hanya Sekretaris Akademik atau Admin yang dapat mengakses portal ini.');
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'isWaka' => true,
                'canEditIjazah' => $user->canModule('nilai_ijazah', 'update') || $user->canModule('nilai_ijazah', 'create'),
                'routePrefix' => 'sekretaris',
                'portalTitle' => 'Sekretaris Akademik',
                'portalSubtitle' => $user->name.' • Administrasi Ujian & Rekap Nilai ('.$kelasList->count().' Kelas)',
                'kelasList' => $kelasList,
                'navLinks' => array_values(array_filter([
                    $user->canModule('administrasi_ujian', 'read') ? ['label' => 'Administrasi Ujian', 'url' => route('sekretaris.index'), 'active' => $routeName === 'sekretaris.index'] : null,
                    $user->canModule('administrasi_ujian', 'read') ? ['label' => 'Kartu Peserta', 'url' => route('sekretaris.kartu-peserta'), 'active' => $routeName === 'sekretaris.kartu-peserta'] : null,
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('sekretaris.rekap-murni'), 'active' => $routeName === 'sekretaris.rekap-murni'] : null,
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('sekretaris.leger-rapor'), 'active' => $routeName === 'sekretaris.leger-rapor'] : null,
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-6', 'url' => route('sekretaris.rekap-semester'), 'active' => $routeName === 'sekretaris.rekap-semester'] : null,
                    $user->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah & SKL', 'url' => route('sekretaris.nilai-ijazah'), 'active' => str_starts_with($routeName, 'sekretaris.nilai-ijazah')] : null,
                    $user->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('sekretaris.rapor-karakter'), 'active' => $routeName === 'sekretaris.rapor-karakter'] : null,
                ])),
            ];
        }

        $isWakaRoute = str_starts_with($routeName, 'waka.');

        if ($isWakaRoute) {
            abort_unless(in_array($user->role, ['waka_akademik', 'admin'], true), 403);
            $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

            return [
                'layout' => 'layouts.portal',
                'isWaka' => true,
                'canEditIjazah' => $user->canModule('nilai_ijazah', 'update') || $user->canModule('nilai_ijazah', 'create'),
                'routePrefix' => 'waka',
                'portalTitle' => 'Waka Akademik & Kurikulum',
                'portalSubtitle' => $user->name.' • Akses Penuh '.$kelasList->count().' Kelas',
                'kelasList' => $kelasList,
                'navLinks' => $this->buildNavLinks('waka', $routeName),
            ];
        }

        abort_unless(in_array($user->role, ['wali_kelas', 'guru'], true), 403);
        $kelasList = Kelas::where('wali_kelas_id', $user->id)->orderBy('tingkat')->orderBy('nama')->get();
        if ($kelasList->isEmpty()) {
            abort(403, 'Akun Anda belum ditugaskan sebagai Wali Kelas pada kelas manapun.');
        }

        return [
            'layout' => 'layouts.portal',
            'isWaka' => false,
            'canEditIjazah' => false,
            'routePrefix' => 'wali-kelas',
            'portalTitle' => 'Wali Kelas',
            'portalSubtitle' => $user->name.' • Kelas '.$kelasList->pluck('nama')->implode(', '),
            'kelasList' => $kelasList,
            'navLinks' => $this->buildNavLinks('wali-kelas', $routeName),
        ];
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildNavLinks(string $prefix, string $currentRoute): array
    {
        $user = request()->user();
        $links = [
            ['label' => 'Dashboard', 'url' => route("{$prefix}.dashboard"), 'active' => $currentRoute === "{$prefix}.dashboard"],
        ];

        if ($user?->canModule('rekap_nilai', 'read')) {
            $links[] = ['label' => 'Nilai Murni', 'url' => route("{$prefix}.rekap-murni"), 'active' => $currentRoute === "{$prefix}.rekap-murni"];
            $links[] = ['label' => 'Leger Rapor', 'url' => route("{$prefix}.leger-rapor"), 'active' => $currentRoute === "{$prefix}.leger-rapor"];
            $links[] = ['label' => 'Rapor Sem 1-6', 'url' => route("{$prefix}.rekap-semester"), 'active' => $currentRoute === "{$prefix}.rekap-semester"];
        }
        if ($user?->canModule('nilai_ijazah', 'read')) {
            $links[] = ['label' => 'Nilai Ijazah', 'url' => route("{$prefix}.nilai-ijazah"), 'active' => str_starts_with($currentRoute, "{$prefix}.nilai-ijazah")];
        }
        if ($user?->canModule('rapor_karakter', 'read')) {
            $links[] = ['label' => 'Rapor Karakter', 'url' => route("{$prefix}.rapor-karakter"), 'active' => $currentRoute === "{$prefix}.rapor-karakter"];
        }

        if (in_array($prefix, ['wali-kelas', 'waka'], true)) {
            if ($user?->canModule('absen_piket', 'read')) {
                $links[] = ['label' => 'Rekap Absen', 'url' => route("{$prefix}.rekap-absen"), 'active' => $currentRoute === "{$prefix}.rekap-absen"];
            }
            if ($user?->canModule('restitusi', 'read')) {
                $links[] = ['label' => 'Catatan Restitusi', 'url' => route("{$prefix}.buku-poin"), 'active' => $currentRoute === "{$prefix}.buku-poin"];
            }
        }

        return $links;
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
