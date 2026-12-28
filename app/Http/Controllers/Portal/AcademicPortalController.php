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
use App\Models\SklArchive;
use App\Models\Ujian;
use App\Models\User;
use App\Services\AcademicRecapService;
use App\Services\AcademicSummaryService;
use App\Services\IjazahService;
use App\Services\NomorSuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

        $classRowsArray = $this->filterRowsBySearch($request, $classRows->all(), ['nama', 'wali_kelas']);
        $paginatedClassRows = $this->paginateRows($request, $classRowsArray, 15);

        return view('portal.academic.dashboard', [
            ...$scope,
            'summary' => $summary,
            'classRows' => $paginatedClassRows,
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

    public function piagamRanking(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless(
            $request->user()?->canModule('rekap_nilai', 'read'),
            403,
            'Peran Anda tidak memiliki izin mencetak Piagam Ranking Kelas.'
        );

        $canParalel = (bool) $scope['isWaka'];
        $rankingMode = ($canParalel && $request->query('mode') === 'paralel') ? 'paralel' : 'kelas';
        $tingkatOptions = $scope['kelasList']
            ->pluck('tingkat')
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $selectedTingkat = (string) $request->query('tingkat', (string) ($tingkatOptions->first() ?? ''));
        if ($selectedTingkat !== '' && ! $tingkatOptions->contains($selectedTingkat)) {
            $selectedTingkat = (string) ($tingkatOptions->first() ?? '');
        }

        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $kelas->loadMissing('waliKelas:id,name,nomor_induk');

        $metric = (string) $request->query('metric', 'nilai_rapor');
        if (! in_array($metric, ['nilai_rapor', 'na_sas', 'nr_as'], true)) {
            $metric = 'nilai_rapor';
        }

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $limit = (int) $request->query('limit', 10);
        if (! in_array($limit, [3, 5, 10], true)) {
            $limit = 10;
        }

        $singleSiswaId = (int) $request->query('siswa_id', 0);
        $frameOptions = [
            'biru-pilar' => [
                'label' => 'Ukir Klasik Halus',
                'file' => 'images/piagam/frame-biru-pilar.png',
                'accent' => '#111827',
            ],
            'navy-ukir' => [
                'label' => 'Navy Ukir Klasik',
                'file' => 'images/piagam/frame-navy-ukir.png',
                'accent' => '#0b147a',
            ],
            'biru-tua-ukir' => [
                'label' => 'Biru Tua Ukir',
                'file' => 'images/piagam/frame-biru-tua-ukir.png',
                'accent' => '#08437f',
            ],
            'maroon-filigree' => [
                'label' => 'Maroon Filigree',
                'file' => 'images/piagam/frame-maroon-filigree.png',
                'accent' => '#7a0924',
            ],
            'hitam-ukir' => [
                'label' => 'Hitam Ukir Resmi',
                'file' => 'images/piagam/frame-hitam-ukir.png',
                'accent' => '#111827',
            ],
        ];
        $theme = (string) $request->query('theme', 'biru-pilar');
        if (! array_key_exists($theme, $frameOptions)) {
            $theme = 'biru-pilar';
        }

        $showAvg = $request->has('show_avg')
            ? $request->boolean('show_avg')
            : true;
        $showSum = $request->has('show_sum')
            ? $request->boolean('show_sum')
            : true;
        $showNomor = $request->has('show_nomor')
            ? $request->boolean('show_nomor')
            : true;
        $showWali = $rankingMode === 'kelas' && ($request->has('show_wali')
            ? $request->boolean('show_wali')
            : false);

        $isGanjil = str_contains($semester, '1') || str_contains(mb_strtolower($semester), 'ganjil');
        $defaultKegiatan = $isGanjil
            ? 'Kegiatan Asesmen Sumatif Akhir Semester (ASAS) Ganjil'
            : 'Kegiatan Asesmen Sumatif Akhir Tahun (ASAT) Genap';

        if ($rankingMode === 'paralel' && $selectedTingkat !== '') {
            $paralelData = $this->recapService->getTingkatRanking($selectedTingkat, $semester, $tahun, $metric);
            $rankedRows = collect($paralelData['rows'])->values();
        } else {
            $matrix = $this->recapService->getClassMatrix($kelas->id, $semester, $tahun, $metric);
            $rankedRows = collect($matrix['rows'])
                ->filter(fn (array $r): bool => $r['rank'] !== null && $r['avg'] !== null)
                ->map(function (array $r) use ($kelas): array {
                    $r['kelas_nama'] = $kelas->nama;

                    return $r;
                })
                ->sortBy('rank')
                ->values();
        }

        if ($singleSiswaId > 0) {
            $winners = $rankedRows->where('siswa_id', $singleSiswaId)->values();
        } else {
            $winners = $rankedRows
                ->filter(fn (array $r): bool => (int) $r['rank'] <= $limit)
                ->values();
        }

        $tahunOptions = CbtSetting::academicYearOptions(
            Gradebook::query()->distinct()->pluck('tahun_pelajaran')->all()
        );

        $defaultTempat = (string) (CbtSetting::get('school_tempat_ttd', '') ?: CbtSetting::get('school_kabupaten', ''));
        $defaultTanggal = now()->translatedFormat('d F Y');
        $defaultWaliNama = (string) ($kelas->waliKelas?->name ?? 'Wali Kelas');
        $defaultWaliNip = (string) ($kelas->waliKelas?->nomor_induk ?: '-');
        $defaultKsNama = (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah');
        $defaultKsNip = (string) CbtSetting::get('headmaster_nip', '-');

        $metricLabels = [
            'nilai_rapor' => 'Nilai Rapor',
            'na_sas' => 'Nilai Murni ASAS / ASAT',
            'nr_as' => 'Nilai Rapor / AS',
        ];

        $backUrl = route("{$scope['routePrefix']}.leger-rapor", [
            'kelas_id' => $kelas->id,
            'semester' => $semester,
            'tahun_pelajaran' => $tahun,
        ]);

        return view('print.piagam-ranking', [
            'kelasList' => $scope['kelasList'],
            'selectedKelas' => $kelas,
            'canParalel' => $canParalel,
            'rankingMode' => $rankingMode,
            'tingkatOptions' => $tingkatOptions,
            'selectedTingkat' => $selectedTingkat,
            'rankedOptions' => $rankedRows,
            'winners' => $winners,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunOptions' => $tahunOptions,
            'metric' => $metric,
            'metricLabel' => $metricLabels[$metric],
            'limit' => $limit,
            'singleSiswaId' => $singleSiswaId,
            'theme' => $theme,
            'frameOptions' => $frameOptions,
            'selectedFrame' => $frameOptions[$theme],
            'showAvg' => $showAvg,
            'showSum' => $showSum,
            'showNomor' => $showNomor,
            'showWali' => $showWali,
            'kegiatanText' => trim((string) $request->query('kegiatan', $defaultKegiatan)),
            'nomorPiagam' => trim((string) $request->query('nomor_piagam', '')),
            'tempatSurat' => trim((string) $request->query('tempat', $defaultTempat)),
            'tanggalSurat' => trim((string) $request->query('tanggal', $defaultTanggal)),
            'waliNama' => $defaultWaliNama,
            'waliNip' => $defaultWaliNip,
            'ksNama' => $defaultKsNama,
            'ksNip' => $defaultKsNip,
            'schoolName' => (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan'),
            'schoolHeaderPemerintah' => (string) (CbtSetting::get('school_header_pemerintah', '') ?: (CbtSetting::get('school_kabupaten', '') !== '' ? 'PEMERINTAH KABUPATEN '.strtoupper((string) CbtSetting::get('school_kabupaten', '')) : '')),
            'schoolHeaderDinas' => (string) CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN'),
            'schoolAksaraJawa' => (string) CbtSetting::get('school_aksara_jawa', ''),
            'schoolKabupaten' => (string) CbtSetting::get('school_kabupaten', ''),
            'schoolAddress' => (string) CbtSetting::get('school_address', ''),
            'schoolPhone' => (string) CbtSetting::get('school_phone', ''),
            'schoolFax' => (string) CbtSetting::get('school_fax', ''),
            'schoolEmail' => (string) CbtSetting::get('school_email', ''),
            'schoolWebsite' => (string) CbtSetting::get('school_website', ''),
            'schoolLogo' => CbtSetting::get('school_logo') ?: null,
            'dinasLogo' => CbtSetting::get('dinas_logo') ?: null,
            'filterUrl' => route("{$scope['routePrefix']}.piagam-ranking"),
            'exportParalelUrl' => $canParalel ? route("{$scope['routePrefix']}.piagam-ranking.export-paralel", [
                'tingkat' => $selectedTingkat,
                'semester' => $semester,
                'tahun_pelajaran' => $tahun,
                'metric' => $metric,
            ]) : null,
            'backUrl' => $backUrl,
        ]);
    }

    public function exportParalelExcel(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless(
            $scope['isWaka'] && $request->user()?->canModule('rekap_nilai', 'read'),
            403,
            'Peran Anda tidak memiliki izin mengekspor ranking paralel per jenjang.'
        );

        $tingkat = trim((string) $request->query('tingkat', ''));
        abort_if($tingkat === '', 422, 'Pilih jenjang / tingkat terlebih dahulu.');

        $metric = (string) $request->query('metric', 'nilai_rapor');
        if (! in_array($metric, ['nilai_rapor', 'na_sas', 'nr_as'], true)) {
            $metric = 'nilai_rapor';
        }

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $data = $this->recapService->getTingkatRanking($tingkat, $semester, $tahun, $metric);

        $header = ['Peringkat Paralel', 'Nama Siswa', 'NIS', 'Kelas', 'Peringkat Kelas', 'Jumlah Nilai', 'Rata-rata'];
        $rows = [];
        foreach ($data['rows'] as $r) {
            $rows[] = [
                $r['rank'],
                $r['name'],
                $r['nis'] !== '-' ? $r['nis'] : $r['nomor_induk'],
                $r['kelas_nama'] ?? '-',
                $r['rank_kelas'] ?? '-',
                $r['sum'] ?? '',
                $r['avg'] ?? '',
            ];
        }

        $filename = 'ranking-paralel-tingkat-'.strtolower(str_replace(' ', '-', $tingkat)).'-'.str_replace('/', '-', $tahun).'.xlsx';

        return Excel::download(new SimpleArrayExport($header, $rows, 'Paralel Tingkat '.$tingkat), $filename);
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

    public function remedial(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat daftar remedial.');

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';

        $allowedKelasIds = $scope['kelasList']->pluck('id')->all();
        $tingkatOptions = $scope['kelasList']->pluck('tingkat')->filter()->unique()->sort()->values();
        $selectedTingkat = trim((string) $request->query('tingkat', ''));
        $selectedKelasId = (int) $request->query('kelas_id', 0);
        if ($selectedKelasId > 0 && ! in_array($selectedKelasId, $allowedKelasIds, true)) {
            $selectedKelasId = 0;
        }
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $this->recapService->getRemedialList(
            $allowedKelasIds,
            $semester,
            $tahun,
            $metric,
            $selectedKelasId > 0 ? $selectedKelasId : null,
            $selectedMapelId > 0 ? $selectedMapelId : null,
            $selectedTingkat !== '' ? $selectedTingkat : null
        );

        $filteredRows = $this->filterRowsBySearch($request, $data['rows'], ['name', 'nis', 'kelas_nama', 'mapel_nama', 'guru_nama']);
        $paginator = $this->paginateRows($request, $filteredRows, 25);

        return view('portal.academic.remedial', [
            ...$scope,
            'mapels' => MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']),
            'tingkatOptions' => $tingkatOptions,
            'selectedTingkat' => $selectedTingkat,
            'selectedKelasId' => $selectedKelasId,
            'selectedMapelId' => $selectedMapelId,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'metric' => $metric,
            'rows' => $paginator,
            'stats' => $data['stats'],
            'activeTab' => 'remedial',
        ]);
    }

    public function exportRemedialExcel(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403);

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';

        $allowedKelasIds = $scope['kelasList']->pluck('id')->all();
        $selectedTingkat = trim((string) $request->query('tingkat', ''));
        $selectedKelasId = (int) $request->query('kelas_id', 0);
        if ($selectedKelasId > 0 && ! in_array($selectedKelasId, $allowedKelasIds, true)) {
            $selectedKelasId = 0;
        }
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $this->recapService->getRemedialList(
            $allowedKelasIds,
            $semester,
            $tahun,
            $metric,
            $selectedKelasId > 0 ? $selectedKelasId : null,
            $selectedMapelId > 0 ? $selectedMapelId : null,
            $selectedTingkat !== '' ? $selectedTingkat : null
        );

        $filteredRows = $this->filterRowsBySearch($request, $data['rows'], ['name', 'nis', 'kelas_nama', 'mapel_nama', 'guru_nama']);
        $header = ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran', 'Guru Pengampu', 'Nilai', 'KKTP', 'Selisih Kurang'];
        $exportRows = [];
        foreach ($filteredRows as $idx => $r) {
            $exportRows[] = [
                $idx + 1,
                $r['nis'],
                $r['name'],
                $r['kelas_nama'],
                $r['mapel_nama'],
                $r['guru_nama'],
                $r['score'],
                $r['kktp'],
                '-'.$r['selisih'],
            ];
        }

        $filename = 'daftar-remedial-kktp-'.str_replace('/', '-', $tahun).'.xlsx';

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Daftar Remedial'), $filename);
    }

    public function perbandinganKelas(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless(
            $scope['isWaka'] && $request->user()?->canModule('rekap_nilai', 'read'),
            403,
            'Perbandingan nilai antar kelas hanya untuk Admin Akademik, Waka Akademik, atau Sekretaris Akademik.'
        );

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';

        $tingkatOptions = $scope['kelasList']->pluck('tingkat')->filter()->unique()->sort()->values();
        $selectedTingkat = (string) $request->query('tingkat', (string) ($tingkatOptions->first() ?? ''));
        if ($selectedTingkat !== '' && ! $tingkatOptions->contains($selectedTingkat)) {
            $selectedTingkat = (string) ($tingkatOptions->first() ?? '');
        }
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $selectedTingkat !== ''
            ? $this->recapService->getClassComparisonByTingkat(
                $selectedTingkat,
                $semester,
                $tahun,
                $metric,
                $selectedMapelId > 0 ? $selectedMapelId : null
            )
            : ['tingkat' => '', 'rows' => [], 'summary' => ['jenjang_avg' => null, 'kelas_tertinggi' => '-', 'kelas_terendah' => '-', 'jenjang_ketuntasan' => null]];

        $allRows = $data['rows'];
        $filteredRows = $this->filterRowsBySearch($request, $allRows, ['kelas_nama', 'wali_kelas']);
        $paginator = $this->paginateRows($request, $filteredRows, 10);

        return view('portal.academic.perbandingan-kelas', [
            ...$scope,
            'mapels' => MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']),
            'tingkatOptions' => $tingkatOptions,
            'selectedTingkat' => $selectedTingkat,
            'selectedMapelId' => $selectedMapelId,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'metric' => $metric,
            'rows' => $paginator,
            'allRows' => $allRows,
            'summary' => $data['summary'],
            'activeTab' => 'perbandingan-kelas',
        ]);
    }

    public function exportPerbandinganKelasExcel(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($scope['isWaka'] && $request->user()?->canModule('rekap_nilai', 'read'), 403);

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';
        $tingkatOptions = $scope['kelasList']->pluck('tingkat')->filter()->unique()->sort()->values();
        $selectedTingkat = (string) $request->query('tingkat', (string) ($tingkatOptions->first() ?? ''));
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $this->recapService->getClassComparisonByTingkat(
            $selectedTingkat,
            $semester,
            $tahun,
            $metric,
            $selectedMapelId > 0 ? $selectedMapelId : null
        );

        $filteredRows = $this->filterRowsBySearch($request, $data['rows'], ['kelas_nama', 'wali_kelas']);
        $header = ['Kelas', 'Wali Kelas', 'Jml Siswa', 'Jml Nilai', 'Rata-rata', 'Tertinggi', 'Terendah', 'Tuntas', 'Belum Tuntas', '% Ketuntasan', 'Selisih dr Jenjang'];
        $exportRows = [];
        foreach ($filteredRows as $r) {
            $exportRows[] = [
                $r['kelas_nama'],
                $r['wali_kelas'],
                $r['jumlah_siswa'],
                $r['jumlah_nilai'],
                $r['avg'] ?? '',
                $r['max'] ?? '',
                $r['min'] ?? '',
                $r['tuntas'],
                $r['remedial'],
                $r['ketuntasan'] !== null ? $r['ketuntasan'].'%' : '',
                $r['delta'] !== null ? ($r['delta'] >= 0 ? '+'.$r['delta'] : $r['delta']) : '',
            ];
        }

        $filename = 'perbandingan-kelas-tingkat-'.strtolower(str_replace(' ', '-', $selectedTingkat)).'-'.str_replace('/', '-', $tahun).'.xlsx';

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Tingkat '.$selectedTingkat), $filename);
    }

    public function progresNilai(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless(
            $scope['isWaka'] && $request->user()?->canModule('rekap_nilai', 'read'),
            403,
            'Checklist progres input nilai hanya untuk Admin Akademik, Waka Akademik, atau Sekretaris Akademik.'
        );

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';
        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'incomplete', 'belum', 'sebagian', 'selesai'], true)) {
            $statusFilter = 'all';
        }

        $allowedKelasIds = $scope['kelasList']->pluck('id')->all();
        $tingkatOptions = $scope['kelasList']->pluck('tingkat')->filter()->unique()->sort()->values();
        $selectedTingkat = trim((string) $request->query('tingkat', ''));
        $selectedKelasId = (int) $request->query('kelas_id', 0);
        if ($selectedKelasId > 0 && ! in_array($selectedKelasId, $allowedKelasIds, true)) {
            $selectedKelasId = 0;
        }
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $this->recapService->getGradeInputProgress(
            $allowedKelasIds,
            $semester,
            $tahun,
            $metric,
            $selectedTingkat !== '' ? $selectedTingkat : null,
            $selectedKelasId > 0 ? $selectedKelasId : null,
            $selectedMapelId > 0 ? $selectedMapelId : null
        );

        $rows = match ($statusFilter) {
            'incomplete' => array_values(array_filter($data['rows'], fn (array $r): bool => $r['status'] !== 'selesai')),
            'belum', 'sebagian', 'selesai' => array_values(array_filter($data['rows'], fn (array $r): bool => $r['status'] === $statusFilter)),
            default => $data['rows'],
        };

        $rows = $this->filterRowsBySearch($request, $rows, ['kelas_nama', 'mapel_nama', 'guru_nama']);
        $paginator = $this->paginateRows($request, $rows, 25);

        return view('portal.academic.progres-nilai', [
            ...$scope,
            'mapels' => MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']),
            'tingkatOptions' => $tingkatOptions,
            'selectedTingkat' => $selectedTingkat,
            'selectedKelasId' => $selectedKelasId,
            'selectedMapelId' => $selectedMapelId,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'metric' => $metric,
            'statusFilter' => $statusFilter,
            'rows' => $paginator,
            'stats' => $data['stats'],
            'activeTab' => 'progres-nilai',
        ]);
    }

    public function exportProgresNilaiExcel(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($scope['isWaka'] && $request->user()?->canModule('rekap_nilai', 'read'), 403);

        $semester = (string) $request->query('semester', '1(Ganjil)');
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));
        $metric = $request->query('metric') === 'na_sas' ? 'na_sas' : 'nilai_rapor';
        $statusFilter = (string) $request->query('status', 'all');

        $allowedKelasIds = $scope['kelasList']->pluck('id')->all();
        $selectedTingkat = trim((string) $request->query('tingkat', ''));
        $selectedKelasId = (int) $request->query('kelas_id', 0);
        if ($selectedKelasId > 0 && ! in_array($selectedKelasId, $allowedKelasIds, true)) {
            $selectedKelasId = 0;
        }
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $data = $this->recapService->getGradeInputProgress(
            $allowedKelasIds,
            $semester,
            $tahun,
            $metric,
            $selectedTingkat !== '' ? $selectedTingkat : null,
            $selectedKelasId > 0 ? $selectedKelasId : null,
            $selectedMapelId > 0 ? $selectedMapelId : null
        );

        $rows = match ($statusFilter) {
            'incomplete' => array_values(array_filter($data['rows'], fn (array $r): bool => $r['status'] !== 'selesai')),
            'belum', 'sebagian', 'selesai' => array_values(array_filter($data['rows'], fn (array $r): bool => $r['status'] === $statusFilter)),
            default => $data['rows'],
        };

        $rows = $this->filterRowsBySearch($request, $rows, ['kelas_nama', 'mapel_nama', 'guru_nama']);
        $header = ['No', 'Kelas', 'Mata Pelajaran', 'Guru Pengampu', 'Terisi', 'Total Siswa', 'Kurang', 'Progres (%)', 'Status'];
        $exportRows = [];
        foreach ($rows as $idx => $r) {
            $statusLabel = match ($r['status']) {
                'selesai' => 'Selesai',
                'sebagian' => 'Sebagian',
                default => 'Belum Input',
            };
            $exportRows[] = [
                $idx + 1,
                $r['kelas_nama'],
                $r['mapel_nama'],
                $r['guru_nama'],
                $r['terisi'],
                $r['total_siswa'],
                $r['kosong'],
                $r['percent'].'%',
                $statusLabel,
            ];
        }

        $filename = 'progres-input-nilai-'.str_replace('/', '-', $tahun).'.xlsx';

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Progres Input'), $filename);
    }

    public function rekapSemester(Request $request): View
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('rekap_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rapor Semester 1–6.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $selectedMapelId = (int) ($request->query('mapel_id') ?: ($mapels->first()?->id ?? 0));
        $nrMode = $request->query('nr_mode') === '1-5' ? '1-5' : '1-6';
        $maxSemester = $nrMode === '1-5' ? 5 : 6;

        $rows = $selectedMapelId > 0
            ? $this->recapService->getSemester1To6ByMapel($kelas->id, $selectedMapelId, $maxSemester)
            : [];
        $rows = $this->filterRowsBySearch($request, $rows, ['name', 'nomor_induk', 'nis']);
        $paginator = $this->paginateRows($request, $rows, 25);

        return view('portal.academic.rekap-semester', [
            ...$scope,
            'selectedKelas' => $kelas,
            'mapels' => $mapels,
            'selectedMapelId' => $selectedMapelId,
            'nrMode' => $nrMode,
            'maxSemester' => $maxSemester,
            'rows' => $paginator,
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
        $nrMode = $request->query('nr_mode') === '1-5' ? '1-5' : '1-6';
        $maxSemester = $nrMode === '1-5' ? 5 : 6;
        $rows = $this->recapService->getSemester1To6ByMapel($kelas->id, $mapel->id, $maxSemester);

        $filename = 'rekap-sem'.$nrMode.'-'.str_replace(' ', '-', strtolower($kelas->nama.'-'.$mapel->nama)).'.xlsx';
        $header = ['No', 'NIS', 'NISN', 'No. Peserta', 'Nama Siswa'];
        for ($s = 1; $s <= $maxSemester; $s++) {
            $header[] = 'Sem '.$s;
        }
        $header[] = 'Rata-rata NR (Sem '.$nrMode.')';

        $exportRows = [];
        foreach ($rows as $r) {
            $line = [
                $r['no'],
                $r['nis'] ?? '-',
                $r['nomor_induk'] ?? '-',
                $r['nomor_peserta'],
                $r['name'],
            ];
            for ($s = 1; $s <= $maxSemester; $s++) {
                $line[] = $r['semesters'][$s] ?? '';
            }
            $line[] = $r['nr_rata'] ?? '';
            $exportRows[] = $line;
        }

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Sem '.$nrMode.' '.$kelas->nama), $filename);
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
        $queryNrMode = (string) $request->query('nr_mode', '');
        $nrMode = in_array($queryNrMode, [IjazahService::MODE_1_TO_5, IjazahService::MODE_1_TO_6], true)
            ? $queryNrMode
            : $this->ijazahService->getNrMode($tahun);
        $nrModeLabel = $this->ijazahService->nrModeLabel($nrMode);

        $matrix = $mode === 'leger'
            ? $this->ijazahService->getClassIjazahMatrix($kelas->id, $tahun, $nrMode)
            : ['mapels' => $mapels, 'rows' => []];

        $rows = $mode === 'detail' && $selectedMapelId > 0
            ? $this->ijazahService->getRows($kelas->id, $selectedMapelId, $tahun, $nrMode)
            : [];

        $ujians = $mode === 'detail' && $scope['canEditIjazah'] && $selectedMapelId > 0
            ? Ujian::where('mata_pelajaran_id', $selectedMapelId)->latest('id')->get(['id', 'judul'])
            : collect();

        $matrixRows = $mode === 'leger'
            ? $this->paginateRows(
                $request,
                $this->filterRowsBySearch($request, $matrix['rows'], ['name', 'nomor_induk']),
                25
            )
            : [];

        return view('portal.academic.nilai-ijazah', [
            ...$scope,
            'selectedKelas' => $kelas,
            'mode' => $mode,
            'mapels' => $mapels,
            'selectedMapelId' => $selectedMapelId,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'nrMode' => $nrMode,
            'nrModeLabel' => $nrModeLabel,
            'matrixRows' => $matrixRows,
            'rows' => $rows,
            'ujians' => $ujians,
            'activeTab' => 'nilai-ijazah',
        ]);
    }

    public function updateIjazahNrMode(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $user = $request->user();
        abort_unless($scope['canEditIjazah'] && $user->canModule('nilai_ijazah', 'update'), 403, 'Peran Anda tidak memiliki izin mengubah dasar semester Nilai Ijazah.');

        $validated = $request->validate([
            'tahun_pelajaran' => ['required', 'string', 'max:30'],
            'nr_mode' => ['required', 'in:1-6,1-5'],
        ]);

        $mode = $this->ijazahService->setNrMode($validated['tahun_pelajaran'], $validated['nr_mode']);
        $updatedCount = $this->ijazahService->recalculateByYearAndMode($validated['tahun_pelajaran'], $mode, (int) $user->id);
        $label = $this->ijazahService->nrModeLabel($mode);

        AuditLog::record(
            'ijazah.mode_update',
            "Mengubah dasar NR Nilai Ijazah TP {$validated['tahun_pelajaran']} menjadi {$label} ({$updatedCount} entri dihitung ulang)",
            'cbt_setting',
            null,
            ['tahun_pelajaran' => $validated['tahun_pelajaran'], 'nr_mode' => $mode, 'recalculated' => $updatedCount]
        );

        return back()->with('success', "Dasar NR Rapor TP {$validated['tahun_pelajaran']} diubah ke {$label}. {$updatedCount} data nilai ijazah telah dihitung ulang.");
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
        $label = $this->ijazahService->nrModeLabel($this->ijazahService->getNrMode($validated['tahun_pelajaran']));

        return back()->with('success', "Berhasil menarik Nilai Rapor {$label} untuk {$count} siswa.");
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

    public function downloadIjazahTemplate(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        abort_unless($request->user()?->canModule('nilai_ijazah', 'read'), 403, 'Peran Anda tidak memiliki izin mengunduh template Nilai Ijazah.');
        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $mapelId = (int) $request->query('mapel_id', 0);
        $mapel = MataPelajaran::findOrFail($mapelId);
        $tahun = (string) $request->query('tahun_pelajaran', CbtSetting::get('academic_year', '2026/2027'));

        $rows = $this->ijazahService->getRows($kelas->id, $mapel->id, $tahun);
        $header = ['NIS', 'No. Peserta', 'Nama Siswa', 'S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'Ada UP?', 'UT', 'UP'];

        $exportRows = [];
        foreach ($rows as $r) {
            $exportRows[] = [
                $r['nomor_induk'] !== '-' ? $r['nomor_induk'] : '',
                $r['nomor_peserta'] !== '-' ? $r['nomor_peserta'] : '',
                $r['name'],
                $r['nr_sem_1'] ?? '',
                $r['nr_sem_2'] ?? '',
                $r['nr_sem_3'] ?? '',
                $r['nr_sem_4'] ?? '',
                $r['nr_sem_5'] ?? '',
                $r['nr_sem_6'] ?? '',
                $r['has_praktik'] ? 'Ya' : 'Tidak',
                $r['ut_score'] ?? '',
                $r['up_score'] ?? '',
            ];
        }

        $filename = 'template-nilai-ijazah-'.str_replace(' ', '-', strtolower($kelas->nama.'-'.$mapel->nama)).'.xlsx';

        return Excel::download(new SimpleArrayExport($header, $exportRows, 'Template '.$kelas->nama), $filename);
    }

    public function importIjazahExcel(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $user = $request->user();
        abort_unless($scope['canEditIjazah'] && $user->canModule('nilai_ijazah', 'update'), 403, 'Peran Anda tidak memiliki izin Import Nilai Ijazah.');

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:30'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $spreadsheet = IOFactory::load($validated['file']->getRealPath());
        $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $result = $this->ijazahService->importFromArray(
            (int) $validated['kelas_id'],
            (int) $validated['mata_pelajaran_id'],
            $validated['tahun_pelajaran'],
            $sheetRows,
            (int) $user->id
        );

        $nrLabel = $this->ijazahService->nrModeLabel($this->ijazahService->getNrMode($validated['tahun_pelajaran']));
        AuditLog::record(
            'ijazah.import',
            "Import Excel Nilai Ijazah ({$nrLabel}): {$result['imported']} berhasil, {$result['skipped']} dilewati",
            'kelas',
            (int) $validated['kelas_id'],
            ['mapel_id' => (int) $validated['mata_pelajaran_id'], 'tahun_pelajaran' => $validated['tahun_pelajaran'], ...$result]
        );

        $msg = "Import selesai ({$nrLabel}): {$result['imported']} siswa berhasil diimport";
        if ($result['skipped'] > 0) {
            $msg .= ", {$result['skipped']} baris dilewati (NIS/No. Peserta tidak cocok).";
        } else {
            $msg .= '.';
        }

        return back()->with('success', $msg);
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

        $queryNrMode = (string) $request->query('nr_mode', '');
        $nrMode = in_array($queryNrMode, [IjazahService::MODE_1_TO_5, IjazahService::MODE_1_TO_6], true)
            ? $queryNrMode
            : $this->ijazahService->getNrMode($tahun);

        if ($mapelId <= 0 || $request->query('mode') === 'leger') {
            $matrix = $this->ijazahService->getClassIjazahMatrix($kelas->id, $tahun, $nrMode);
            $filename = 'rekap-nilai-ijazah-sem'.$nrMode.'-'.str_replace(' ', '-', strtolower($kelas->nama)).'.xlsx';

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
        $rows = $this->ijazahService->getRows($kelas->id, $mapel->id, $tahun, $nrMode);
        $nrLabel = $this->ijazahService->nrModeLabel($nrMode);
        $s6Header = $nrMode === IjazahService::MODE_1_TO_5 ? 'S6 (Tidak Dihitung)' : 'S6';
        $filename = 'nilai-ijazah-'.str_replace(' ', '-', strtolower($kelas->nama.'-'.$mapel->nama)).'.xlsx';
        $header = ['No', 'NIS', 'No. Peserta', 'Nama Siswa', 'S1', 'S2', 'S3', 'S4', 'S5', $s6Header, "NR {$nrLabel} (60%)", 'UT', 'UP', 'AS (40%)', 'Nilai Ijazah (NI)'];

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
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        if ($search !== '') {
            $reports = $reports->filter(function ($rep) use ($search): bool {
                $haystack = implode(' ', [
                    (string) ($rep->user?->name ?? ''),
                    (string) ($rep->user?->nis ?? ''),
                    (string) ($rep->user?->nomor_induk ?? ''),
                    (string) ($rep->ujian?->judul ?? ''),
                    (string) ($rep->predikat ?? ''),
                    (string) ($rep->catatan_manual ?? ''),
                    (string) ($rep->catatan_deskripsi ?? ''),
                ]);

                return str_contains(mb_strtolower($haystack), $search);
            })->values();
        }
        $allowedPerPage = [10, 15, 25, 50, 100];
        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 25;
        }
        $currentPage = max(1, (int) $request->query('page', 1));
        $paginatedReports = new LengthAwarePaginator(
            $reports->forPage($currentPage, $perPage)->values(),
            $reports->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('portal.academic.rapor-karakter', [
            ...$scope,
            'selectedKelas' => $kelas,
            'reports' => $paginatedReports,
            'activeTab' => 'rapor-karakter',
            'printLeftRole' => 'Waka Kesiswaan',
            'printLeftName' => User::where('role', 'waka_akademik')->where('is_active', true)->value('name') ?: 'Waka Kesiswaan',
            'printLeftNip' => User::where('role', 'waka_akademik')->where('is_active', true)->value('nomor_induk') ?: '-',
        ]);
    }

    public function cetakSkl(Request $request): View
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');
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
        $nomorSuratInput = trim((string) $request->query('nomor_surat', ''));
        $nomorSuratService = app(NomorSuratService::class);
        $isAutoNumberMode = $nomorSuratService->isEnabled(NomorSuratService::DOC_SKL);
        $nomorSuratFinal = $nomorSuratInput !== ''
            ? $nomorSuratInput
            : $nomorSuratService->suggest(NomorSuratService::DOC_SKL);

        $lastArchiveNomor = SklArchive::whereNotNull('nomor_surat')
            ->where('nomor_surat', '!=', '')
            ->latest('printed_at')
            ->latest('id')
            ->value('nomor_surat');

        $duplicateArchive = null;
        if ($nomorSuratFinal !== '') {
            $duplicateArchive = SklArchive::with('siswa:id,name')
                ->where('nomor_surat', $nomorSuratFinal)
                ->latest('id')
                ->first();
        }

        return view('print.skl', [
            'kelas' => $kelas,
            'tahunPelajaran' => $tahun,
            'siswaId' => $siswaId,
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
            'nomorSurat' => $nomorSuratFinal,
            'isAutoNumberMode' => $isAutoNumberMode,
            'lastArchiveNomor' => $lastArchiveNomor,
            'duplicateArchive' => $duplicateArchive,
            'archivedRecord' => null,
            'autoPrint' => $request->boolean('autoprint'),
            'saveArchiveUrl' => route("{$scope['routePrefix']}.nilai-ijazah.skl-arsip.store"),
            'archiveIndexUrl' => route("{$scope['routePrefix']}.nilai-ijazah.skl-arsip", ['kelas_id' => $kelas->id, 'tahun_pelajaran' => $tahun]),
            'npsn' => (string) (CbtSetting::get('school_npsn') ?: '-'),
            'kabupaten' => (string) (CbtSetting::get('school_kabupaten') ?: '-'),
            'propinsi' => (string) (CbtSetting::get('school_propinsi') ?: '-'),
            'tanggalLulus' => (string) $request->query('tanggal_lulus', now()->translatedFormat('d F Y')),
            'tempatSurat' => (string) $request->query('tempat_surat', CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: '')),
            'nipKepala' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
            'backUrl' => route("{$scope['routePrefix']}.nilai-ijazah", ['kelas_id' => $kelas->id, 'tahun_pelajaran' => $tahun]),
        ]);
    }

    public function sklArchives(Request $request): View
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');

        $kelasId = (int) $request->query('kelas_id', 0);
        $tahun = trim((string) $request->query('tahun_pelajaran', ''));
        $search = trim((string) $request->query('q', ''));
        $nomorFilter = (string) $request->query('nomor_status', '');

        $query = SklArchive::with(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama', 'pencetak:id,name'])
            ->when($kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($tahun !== '', fn ($q) => $q->where('tahun_pelajaran', $tahun))
            ->when($nomorFilter === 'bernomor', fn ($q) => $q->whereNotNull('nomor_surat')->where('nomor_surat', '!=', ''))
            ->when($nomorFilter === 'kosong', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('nomor_surat')->orWhere('nomor_surat', '')))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nomor_surat', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('nomor_induk', 'like', "%{$search}%"));
                });
            })
            ->latest('printed_at')
            ->latest('id');

        $archives = $query->paginate(20)->withQueryString();

        $duplicateNumbers = SklArchive::select('nomor_surat')
            ->whereNotNull('nomor_surat')
            ->where('nomor_surat', '!=', '')
            ->groupBy('nomor_surat')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nomor_surat')
            ->all();

        $tahunOptions = SklArchive::select('tahun_pelajaran')
            ->distinct()
            ->orderByDesc('tahun_pelajaran')
            ->pluck('tahun_pelajaran')
            ->all();

        $activeYear = (string) CbtSetting::get('academic_year', '2026/2027');
        if (! in_array($activeYear, $tahunOptions, true)) {
            array_unshift($tahunOptions, $activeYear);
        }

        $nomorSuratService = app(NomorSuratService::class);

        return view('portal.academic.skl-arsip', [
            'layout' => $scope['layout'] ?? 'layouts.portal',
            'routePrefix' => $scope['routePrefix'],
            'kelasList' => $scope['kelasList'],
            'archives' => $archives,
            'duplicateNumbers' => $duplicateNumbers,
            'tahunOptions' => $tahunOptions,
            'filters' => [
                'kelas_id' => $kelasId,
                'tahun_pelajaran' => $tahun,
                'q' => $search,
                'nomor_status' => $nomorFilter,
            ],
            'isAutoNumberMode' => $nomorSuratService->isEnabled(NomorSuratService::DOC_SKL),
            'lastArchiveNomor' => SklArchive::whereNotNull('nomor_surat')
                ->where('nomor_surat', '!=', '')
                ->latest('printed_at')
                ->latest('id')
                ->value('nomor_surat'),
        ]);
    }

    public function storeSklArchive(Request $request): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:20'],
            'siswa_id' => ['nullable', 'integer'],
            'nomor_surat' => ['nullable', 'string', 'max:150'],
            'tempat_surat' => ['nullable', 'string', 'max:120'],
            'tanggal_lulus' => ['nullable', 'string', 'max:80'],
            'action' => ['nullable', 'string', 'in:save,save_and_print'],
        ]);

        $kelas = $this->resolveSelectedKelas($request, $scope['kelasList']);
        $tahun = $validated['tahun_pelajaran'];
        $siswaId = (int) ($validated['siswa_id'] ?? 0);
        $rawNomor = trim((string) ($validated['nomor_surat'] ?? ''));
        $tempatSurat = trim((string) ($validated['tempat_surat'] ?? ''));
        $tanggalLulus = trim((string) ($validated['tanggal_lulus'] ?? now()->translatedFormat('d F Y')));

        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->where('is_active', true)
            ->when($siswaId > 0, fn ($q) => $q->whereKey($siswaId))
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'nomor_induk', 'nomor_peserta', 'agama']);

        if ($students->isEmpty()) {
            return back()->with('error', 'Tidak ada siswa aktif yang dapat diarsipkan.');
        }

        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode', 'agama']);
        $entriesBySiswa = IjazahEntry::where('kelas_id', $kelas->id)
            ->where('tahun_pelajaran', $tahun)
            ->whereIn('siswa_id', $students->pluck('id')->all())
            ->get(['siswa_id', 'mata_pelajaran_id', 'nilai_ijazah'])
            ->groupBy('siswa_id');

        $sklItems = $this->buildSklItems($students, $mapels, $entriesBySiswa);
        $nomorSuratService = app(NomorSuratService::class);
        $isAutoMode = $nomorSuratService->isEnabled(NomorSuratService::DOC_SKL);
        $duplicateFound = false;
        $savedCount = 0;
        $lastSavedNomor = $rawNomor;
        $sequenceAdvanced = false;

        foreach ($sklItems as $item) {
            /** @var User $student */
            $student = $item['student'];
            $nomorToSave = $rawNomor;
            $usedAuto = false;

            if ($isAutoMode && $rawNomor === '') {
                $nomorToSave = $nomorSuratService->consumeNext(NomorSuratService::DOC_SKL);
                $usedAuto = true;
            } elseif ($isAutoMode && $rawNomor !== '' && ! $sequenceAdvanced) {
                $expected = $nomorSuratService->preview(NomorSuratService::DOC_SKL);
                if ($rawNomor === $expected) {
                    $nomorSuratService->advanceIfMatches(NomorSuratService::DOC_SKL, $rawNomor);
                    $usedAuto = true;
                    $sequenceAdvanced = true;
                }
            }

            if ($nomorToSave !== '') {
                $exists = SklArchive::where('nomor_surat', $nomorToSave)->exists();
                if ($exists) {
                    $duplicateFound = true;
                }
            }

            SklArchive::create([
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => $tahun,
                'nomor_surat' => $nomorToSave !== '' ? $nomorToSave : null,
                'is_auto_number' => $usedAuto,
                'tempat_surat' => $tempatSurat !== '' ? $tempatSurat : null,
                'tanggal_lulus' => $tanggalLulus !== '' ? $tanggalLulus : null,
                'rata_rata' => $item['average'],
                'subjects_snapshot' => $item['subjects'],
                'dicetak_oleh' => $request->user()?->id,
                'printed_at' => now(),
            ]);

            $lastSavedNomor = $nomorToSave;
            $savedCount++;
        }

        AuditLog::record(
            'skl.archived',
            "Mengarsipkan {$savedCount} dokumen SKL kelas {$kelas->nama} (TP {$tahun})".($lastSavedNomor !== '' ? " [No: {$lastSavedNomor}]" : ' [Tanpa nomor]'),
            'skl_archive',
            null
        );

        $message = "{$savedCount} riwayat cetak SKL berhasil disimpan ke arsip.";
        if ($duplicateFound) {
            $message .= ' Peringatan: nomor surat yang dipakai terdeteksi sudah pernah digunakan pada arsip lain.';
        }

        if (($validated['action'] ?? 'save') === 'save_and_print') {
            $params = [
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => $tahun,
                'nomor_surat' => $rawNomor,
                'tempat_surat' => $tempatSurat,
                'tanggal_lulus' => $tanggalLulus,
                'autoprint' => 1,
            ];
            if ($siswaId > 0) {
                $params['siswa_id'] = $siswaId;
            }

            return redirect()
                ->route("{$scope['routePrefix']}.nilai-ijazah.cetak-skl", $params)
                ->with($duplicateFound ? 'warning' : 'success', $message);
        }

        return redirect()
            ->route("{$scope['routePrefix']}.nilai-ijazah.skl-arsip", ['kelas_id' => $kelas->id, 'tahun_pelajaran' => $tahun])
            ->with($duplicateFound ? 'warning' : 'success', $message);
    }

    public function updateSklArchive(Request $request, SklArchive $sklArchive): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');

        $validated = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:150'],
            'tempat_surat' => ['nullable', 'string', 'max:120'],
            'tanggal_lulus' => ['nullable', 'string', 'max:80'],
        ]);

        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? ''));
        $duplicateExists = $nomorSurat !== ''
            && SklArchive::where('nomor_surat', $nomorSurat)
                ->whereKeyNot($sklArchive->id)
                ->exists();

        $sklArchive->update([
            'nomor_surat' => $nomorSurat !== '' ? $nomorSurat : null,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? '')) ?: null,
            'tanggal_lulus' => trim((string) ($validated['tanggal_lulus'] ?? '')) ?: null,
        ]);

        AuditLog::record(
            'skl.archive_updated',
            "Memperbarui arsip SKL #{$sklArchive->id}".($nomorSurat !== '' ? " (No: {$nomorSurat})" : ' (No dikosongkan)'),
            'skl_archive',
            $sklArchive->id
        );

        $message = "Arsip SKL #{$sklArchive->id} berhasil diperbarui.";
        if ($duplicateExists) {
            $message .= ' Peringatan: nomor surat ini juga dipakai pada arsip SKL lain.';
        }

        return back()->with($duplicateExists ? 'warning' : 'success', $message);
    }

    public function reprintSklArchive(Request $request, SklArchive $sklArchive): View
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');

        $sklArchive->load(['siswa:id,name,nis,nomor_induk,nomor_peserta,agama', 'kelas:id,nama']);
        abort_unless($sklArchive->siswa, 404, 'Data siswa untuk arsip SKL ini tidak ditemukan.');

        $kelas = $sklArchive->kelas ?? (object) ['id' => $sklArchive->kelas_id ?? 0, 'nama' => '-'];
        $subjects = is_array($sklArchive->subjects_snapshot) ? $sklArchive->subjects_snapshot : [];

        return view('print.skl', [
            'kelas' => $kelas,
            'tahunPelajaran' => $sklArchive->tahun_pelajaran,
            'siswaId' => $sklArchive->siswa_id,
            'sklItems' => [[
                'student' => $sklArchive->siswa,
                'subjects' => $subjects,
                'average' => $sklArchive->rata_rata,
            ]],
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
            'nomorSurat' => (string) ($sklArchive->nomor_surat ?? ''),
            'isAutoNumberMode' => $sklArchive->is_auto_number,
            'lastArchiveNomor' => null,
            'duplicateArchive' => null,
            'archivedRecord' => $sklArchive,
            'autoPrint' => $request->boolean('autoprint'),
            'saveArchiveUrl' => null,
            'archiveIndexUrl' => route("{$scope['routePrefix']}.nilai-ijazah.skl-arsip", ['kelas_id' => $sklArchive->kelas_id, 'tahun_pelajaran' => $sklArchive->tahun_pelajaran]),
            'npsn' => (string) (CbtSetting::get('school_npsn') ?: '-'),
            'kabupaten' => (string) (CbtSetting::get('school_kabupaten') ?: '-'),
            'propinsi' => (string) (CbtSetting::get('school_propinsi') ?: '-'),
            'tanggalLulus' => (string) ($sklArchive->tanggal_lulus ?: now()->translatedFormat('d F Y')),
            'tempatSurat' => (string) ($sklArchive->tempat_surat ?: (CbtSetting::get('school_tempat_ttd') ?: (CbtSetting::get('school_kabupaten') ?: ''))),
            'nipKepala' => (string) (CbtSetting::get('headmaster_nip') ?: '-'),
            'backUrl' => route("{$scope['routePrefix']}.nilai-ijazah.skl-arsip", ['kelas_id' => $sklArchive->kelas_id, 'tahun_pelajaran' => $sklArchive->tahun_pelajaran]),
        ]);
    }

    public function destroySklArchive(Request $request, SklArchive $sklArchive): RedirectResponse
    {
        $scope = $this->resolveScope($request);
        $this->authorizeSklAccess($request, $scope, 'read');

        $label = $sklArchive->nomor_surat ?: "#{$sklArchive->id}";
        $sklArchive->delete();

        AuditLog::record(
            'skl.archive_deleted',
            "Menghapus arsip SKL ({$label})",
            'skl_archive',
            $sklArchive->id
        );

        return back()->with('success', 'Data arsip SKL berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    private function authorizeSklAccess(Request $request, array $scope, string $action = 'read'): void
    {
        $user = $request->user();
        abort_unless(
            $user
                && ($user->isAdmin() || $user->isWakaAkademik() || $user->isSekretarisAkademik())
                && in_array($scope['routePrefix'], ['admin.akademik', 'waka', 'sekretaris'], true)
                && $user->canModule('nilai_ijazah', $action),
            403,
            'SKL hanya dapat diakses oleh Admin, Waka Akademik, atau Sekretaris Akademik.'
        );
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
        $filteredRows = $this->filterRowsBySearch($request, $matrix['rows'], ['name', 'nomor_induk', 'nis']);
        $paginator = $this->paginateRows($request, $filteredRows, 25);

        return view('portal.academic.rekap-matrix', [
            ...$scope,
            'selectedKelas' => $kelas,
            'semester' => $semester,
            'tahunPelajaran' => $tahun,
            'tahunPelajaranOptions' => $this->academicYearOptions($tahun),
            'metric' => $metric,
            'pageTitle' => $pageTitle,
            'mapels' => $matrix['mapels'],
            'rows' => $paginator,
            'activeTab' => $activeTab,
        ]);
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
    private function paginateRows(Request $request, array $rows, int $defaultPerPage = 15): LengthAwarePaginator
    {
        $allowed = [10, 15, 25, 50, 100];
        $perPage = (int) $request->query('per_page', $defaultPerPage);
        if (! in_array($perPage, $allowed, true)) {
            $perPage = $defaultPerPage;
        }

        $currentPage = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            array_slice($rows, ($currentPage - 1) * $perPage, $perPage),
            count($rows),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );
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
            abort_unless($user->isAdmin() || $user->isKesiswaan(), 403);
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
                    $user->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('sekretaris.rekap-semester'), 'active' => $routeName === 'sekretaris.rekap-semester'] : null,
                    $user->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah & SKL', 'url' => route('sekretaris.nilai-ijazah'), 'active' => str_starts_with($routeName, 'sekretaris.nilai-ijazah')] : null,
                    $user->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('sekretaris.rapor-karakter'), 'active' => $routeName === 'sekretaris.rapor-karakter'] : null,
                ])),
            ];
        }

        $isWakaRoute = str_starts_with($routeName, 'waka.');

        if ($isWakaRoute) {
            abort_unless($user->isAdmin() || $user->isWakaAkademik(), 403);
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
            $links[] = ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route("{$prefix}.rekap-semester"), 'active' => $currentRoute === "{$prefix}.rekap-semester"];
            $links[] = ['label' => 'Remedial (KKTP)', 'url' => route("{$prefix}.remedial"), 'active' => str_starts_with($currentRoute, "{$prefix}.remedial")];
            if ($prefix === 'waka') {
                $links[] = ['label' => 'Perbandingan Kelas', 'url' => route("{$prefix}.perbandingan-kelas"), 'active' => str_starts_with($currentRoute, "{$prefix}.perbandingan-kelas")];
                $links[] = ['label' => 'Progres Input Nilai', 'url' => route("{$prefix}.progres-nilai"), 'active' => str_starts_with($currentRoute, "{$prefix}.progres-nilai")];
                $links[] = ['label' => 'Kunci & Log Nilai', 'url' => route("{$prefix}.kunci-nilai"), 'active' => str_starts_with($currentRoute, "{$prefix}.kunci-nilai")];
            }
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
