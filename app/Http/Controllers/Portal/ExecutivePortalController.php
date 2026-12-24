<?php

namespace App\Http\Controllers\Portal;

use App\Exports\SimpleArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AbsensiPiketDetail;
use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\KolaborasiOrtu;
use App\Models\PrestasiSiswa;
use App\Models\SupervisionNote;
use App\Models\Ujian;
use App\Models\User;
use App\Services\AcademicRecapService;
use App\Services\AcademicSummaryService;
use App\Services\LoginPageSettingsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExecutivePortalController extends Controller
{
    public function __construct(
        private readonly AcademicSummaryService $summaryService,
        private readonly AcademicRecapService $recapService,
    ) {}

    public function orangTua(Request $request): Response
    {
        $studentId = $request->session()->get('parent_portal_student_id');
        $student = $studentId
            ? User::with(['kelas.waliKelas:id,name'])->where('role', 'siswa')->find($studentId)
            : null;

        $studentData = $student
            ? $this->buildParentStudentData($student)
            : $this->emptyParentStudentData();

        $showParentCognitive = (bool) CbtSetting::get('show_parent_cognitive_score', true);
        $showParentCharacter = (bool) CbtSetting::get('show_parent_character_score', true);
        $showParentRank = (bool) CbtSetting::get('show_parent_rank', false);
        $studentClassRank = ($student && $showParentRank)
            ? $this->resolveParentStudentRank($student)
            : null;

        $allowedTabs = ['ringkasan', 'kehadiran', 'restitusi'];
        if ($showParentCognitive) {
            $allowedTabs[] = 'ujian';
            $allowedTabs[] = 'rapor';
        }
        if ($showParentCharacter) {
            $allowedTabs[] = 'karakter';
        }

        $activeTab = (string) $request->query('tab', 'ringkasan');
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'ringkasan';
        }

        $navLinks = $student ? $this->buildParentNavLinks($activeTab, $showParentCognitive, $showParentCharacter) : [];

        return response()->view('portal.orang-tua.index', [
            'portalTitle' => 'Pemantauan Orang Tua',
            'portalSubtitle' => $student ? "Siswa: {$student->name} (Kelas ".($student->kelas?->nama ?? '-').')' : 'Masuk menggunakan NIS / No. Peserta & PIN Anak',
            'navLinks' => $navLinks,
            'student' => $student,
            'activeTab' => $activeTab,
            'showParentCognitive' => $showParentCognitive,
            'showParentCharacter' => $showParentCharacter,
            'showParentRank' => $showParentRank,
            'studentClassRank' => $studentClassRank,
            'prestasiRecords' => $studentData['prestasiRecords'],
            'totalPoinApresiasi' => $studentData['totalPoinApresiasi'],
            'attempts' => $showParentCognitive ? $studentData['attempts'] : collect(),
            'characterReports' => $showParentCharacter ? $studentData['characterReports'] : collect(),
            'gradebookEntries' => $showParentCognitive ? $studentData['gradebookEntries'] : collect(),
            'ujianTitlesMap' => $studentData['ujianTitlesMap'],
            'attendanceSummary' => $studentData['attendanceSummary'],
            'recentAbsences' => $studentData['recentAbsences'],
            'apresiasiRecords' => $studentData['apresiasiRecords'],
            'restitusiRecords' => $studentData['restitusiRecords'],
            'kolaborasiList' => $studentData['kolaborasiList'],
            'summaryStats' => $studentData['summaryStats'],
            'schoolUi' => app(LoginPageSettingsService::class)->getSettings(),
        ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyParentStudentData(): array
    {
        return [
            'attempts' => collect(),
            'characterReports' => collect(),
            'gradebookEntries' => collect(),
            'ujianTitlesMap' => [],
            'attendanceSummary' => ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0, 'total' => 0, 'percent_hadir' => null],
            'recentAbsences' => collect(),
            'apresiasiRecords' => collect(),
            'restitusiRecords' => collect(),
            'prestasiRecords' => collect(),
            'kolaborasiList' => collect(),
            'totalPoinApresiasi' => 0,
            'summaryStats' => [
                'percent_hadir' => null,
                'avg_ujian' => null,
                'total_ujian' => 0,
                'total_apresiasi' => 0,
                'total_poin_apresiasi' => 0,
                'total_prestasi' => 0,
                'total_restitusi' => 0,
                'total_perlu_tindak_lanjut' => 0,
                'has_alpa_alert' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildParentStudentData(User $student): array
    {
        $attemptsAll = ExamAttempt::where('user_id', $student->id)
            ->whereIn('status', ['selesai', 'waktu_habis']);
        $avgUjian = (clone $attemptsAll)->avg('score_total');
        $totalUjian = (clone $attemptsAll)->count();

        $attempts = ExamAttempt::with('ujian.mataPelajaran')
            ->where('user_id', $student->id)
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->latest('finished_at')
            ->paginate(15, ['*'], 'ujian_page')
            ->withQueryString();

        $characterReports = ExamCharacterReport::with('ujian')
            ->where('user_id', $student->id)
            ->latest('id')
            ->paginate(10, ['*'], 'karakter_page')
            ->withQueryString();

        $gradebookEntries = GradebookEntry::with('gradebook.mataPelajaran')
            ->where('siswa_id', $student->id)
            ->latest('id')
            ->paginate(15, ['*'], 'rapor_page')
            ->withQueryString();

        $ujianIdsFromMap = [];
        foreach ($gradebookEntries as $entry) {
            $map = (array) ($entry->gradebook?->sumatif_ujian_map ?? []);
            foreach ($map as $val) {
                $id = is_array($val) ? (int) ($val['ujian_id'] ?? 0) : (int) $val;
                if ($id > 0) {
                    $ujianIdsFromMap[] = $id;
                }
            }
        }
        $ujianTitlesMap = $ujianIdsFromMap !== []
            ? Ujian::whereIn('id', array_unique($ujianIdsFromMap))->pluck('judul', 'id')->all()
            : [];

        $attendanceCounts = AbsensiPiketDetail::where('siswa_id', $student->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $h = (int) ($attendanceCounts['H'] ?? 0);
        $s = (int) ($attendanceCounts['S'] ?? 0);
        $i = (int) ($attendanceCounts['I'] ?? 0);
        $a = (int) ($attendanceCounts['A'] ?? 0);
        $total = $h + $s + $i + $a;
        $percentHadir = $total > 0 ? round(($h / $total) * 100, 1) : null;

        $recentAbsences = AbsensiPiketDetail::with('header:id,tanggal,catatan')
            ->where('siswa_id', $student->id)
            ->whereIn('status', ['S', 'I', 'A'])
            ->latest('id')
            ->paginate(15, ['*'], 'absen_page')
            ->withQueryString();

        $baseParentNotes = CatatanPoinSiswa::with('pencatat:id,name')
            ->where('siswa_id', $student->id)
            ->where('tampil_di_ortu', true);

        $totalApresiasi = (clone $baseParentNotes)->where('jenis', 'reward')->count();
        $totalPoinApresiasi = (int) (clone $baseParentNotes)->where('jenis', 'reward')->sum('poin');
        $totalRestitusi = (clone $baseParentNotes)->where('jenis', 'pelanggaran')->count();
        $totalPerluTindakLanjut = (clone $baseParentNotes)
            ->where('jenis', 'pelanggaran')
            ->where('status_restitusi', 'perlu_tindak_lanjut')
            ->count();

        $prestasiRecords = PrestasiSiswa::query()
            ->where('siswa_id', $student->id)
            ->where('tampil_di_ortu', true)
            ->orderByDesc('tanggal_lomba')
            ->orderByDesc('id')
            ->get();

        return [
            'attempts' => $attempts,
            'characterReports' => $characterReports,
            'gradebookEntries' => $gradebookEntries,
            'ujianTitlesMap' => $ujianTitlesMap,
            'attendanceSummary' => [
                'H' => $h,
                'S' => $s,
                'I' => $i,
                'A' => $a,
                'total' => $total,
                'percent_hadir' => $percentHadir,
            ],
            'recentAbsences' => $recentAbsences,
            'apresiasiRecords' => (clone $baseParentNotes)->where('jenis', 'reward')->orderByDesc('tanggal')->orderByDesc('id')->paginate(10, ['*'], 'apresiasi_page')->withQueryString(),
            'restitusiRecords' => (clone $baseParentNotes)->where('jenis', 'pelanggaran')->orderByDesc('tanggal')->orderByDesc('id')->paginate(10, ['*'], 'restitusi_page')->withQueryString(),
            'prestasiRecords' => $prestasiRecords,
            'kolaborasiList' => KolaborasiOrtu::with('pencatat:id,name')->where('siswa_id', $student->id)->orderByDesc('tanggal')->orderByDesc('id')->paginate(10, ['*'], 'kolab_page')->withQueryString(),
            'totalPoinApresiasi' => $totalPoinApresiasi,
            'summaryStats' => [
                'percent_hadir' => $percentHadir,
                'avg_ujian' => $avgUjian !== null ? round((float) $avgUjian, 1) : null,
                'total_ujian' => $totalUjian,
                'total_apresiasi' => $totalApresiasi,
                'total_poin_apresiasi' => $totalPoinApresiasi,
                'total_prestasi' => $prestasiRecords->count(),
                'total_restitusi' => $totalRestitusi,
                'total_perlu_tindak_lanjut' => $totalPerluTindakLanjut,
                'has_alpa_alert' => $a >= 3,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveParentStudentRank(User $student): ?array
    {
        if (! $student->kelas_id) {
            return null;
        }

        $activeYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $rawSem = (string) CbtSetting::get('semester', '1(Ganjil)');
        $activeSemester = str_contains(mb_strtolower($rawSem), 'genap') || str_contains($rawSem, '2') ? '2(Genap)' : '1(Ganjil)';
        $matrix = $this->recapService->getClassMatrix((int) $student->kelas_id, $activeSemester, $activeYear, 'nilai_rapor');
        $studentRow = collect($matrix['rows'])->firstWhere('siswa_id', $student->id);
        if (! $studentRow || $studentRow['rank'] === null) {
            return null;
        }

        return [
            'rank' => (int) $studentRow['rank'],
            'kelas_nama' => $student->kelas?->nama ?? '-',
            'semester' => $activeSemester,
            'tahun_pelajaran' => $activeYear,
            'avg' => $studentRow['avg'],
        ];
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildParentNavLinks(string $activeTab, bool $showParentCognitive, bool $showParentCharacter): array
    {
        $links = [
            ['label' => 'Dashboard', 'url' => route('portal.orang-tua', ['tab' => 'ringkasan']), 'active' => $activeTab === 'ringkasan'],
            ['label' => 'Kehadiran', 'url' => route('portal.orang-tua', ['tab' => 'kehadiran']), 'active' => $activeTab === 'kehadiran'],
        ];
        if ($showParentCognitive) {
            $links[] = ['label' => 'Nilai Ujian CBT', 'url' => route('portal.orang-tua', ['tab' => 'ujian']), 'active' => $activeTab === 'ujian'];
            $links[] = ['label' => 'Nilai Rapor', 'url' => route('portal.orang-tua', ['tab' => 'rapor']), 'active' => $activeTab === 'rapor'];
        }
        if ($showParentCharacter) {
            $links[] = ['label' => 'Rapor Karakter', 'url' => route('portal.orang-tua', ['tab' => 'karakter']), 'active' => $activeTab === 'karakter'];
        }
        $links[] = ['label' => 'Restitusi & Apresiasi', 'url' => route('portal.orang-tua', ['tab' => 'restitusi']), 'active' => $activeTab === 'restitusi'];

        return $links;
    }

    public function orangTuaLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:64'],
            'pin' => ['required', 'string', 'max:32'],
        ]);

        $throttleKey = 'parent-portal:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return back()->with('error', 'Terlalu banyak percobaan. Silakan tunggu 1 menit.');
        }

        $identifier = trim($validated['identifier']);
        $pin = trim($validated['pin']);

        $student = User::where('role', 'siswa')
            ->where('is_active', true)
            ->where(function ($q) use ($identifier) {
                $q->where('nomor_induk', $identifier)
                    ->orWhere('nis', $identifier)
                    ->orWhere('nomor_peserta', $identifier);
            })
            ->first();

        $expectedPin = $student?->parent_access_code ?: ($student?->nomor_induk ?: $student?->nis);

        if (! $student || ! $expectedPin || $pin !== (string) $expectedPin) {
            RateLimiter::hit($throttleKey, 60);
            $request->session()->forget('parent_portal_student_id');

            return back()
                ->withInput(['identifier' => $identifier])
                ->with('error', 'NIS / No. Peserta atau PIN Akses Orang Tua tidak cocok.');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget('parent_portal_student_id');
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        $request->session()->put('parent_portal_student_id', $student->id);

        return redirect()->route('portal.orang-tua')
            ->with('success', "Berhasil terhubung ke data {$student->name}.")
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
    }

    public function orangTuaLogout(Request $request): RedirectResponse
    {
        $request->session()->forget('parent_portal_student_id');
        $request->session()->regenerateToken();

        return redirect()->route('portal.orang-tua')
            ->with('success', 'Anda telah keluar dari data siswa.')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
    }

    public function kepalaSekolah(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kepala_sekolah', 'admin'], true), 403);

        $summary = $this->summaryService->getExecutiveSummary();
        $classRows = $this->summaryService->getClassPerformanceRows();
        $warnings = $this->summaryService->getEarlyWarnings();
        $notes = SupervisionNote::with(['pengawas:id,name', 'kepalaSekolah:id,name'])
            ->latest('id')
            ->limit(30)
            ->get();

        return view('portal.kepala-sekolah.index', [
            'portalTitle' => 'Kepala Sekolah',
            'portalSubtitle' => $user->name.' • Executive Summary & Supervisi',
            'summary' => $summary,
            'classRows' => $classRows,
            'warnings' => $warnings,
            'notes' => $notes,
            'navLinks' => [
                ['label' => 'Dashboard KS', 'url' => route('portal.kepala-sekolah'), 'active' => true],
                ['label' => 'Catatan Restitusi', 'url' => route('portal.kepala-sekolah.restitusi'), 'active' => false],
            ],
        ]);
    }

    public function respondSupervision(Request $request, SupervisionNote $note): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['kepala_sekolah', 'admin'], true), 403);

        $validated = $request->validate([
            'respon_kepala_sekolah' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:ditindaklanjuti,selesai'],
        ]);

        $note->update([
            'kepala_sekolah_id' => $user->id,
            'respon_kepala_sekolah' => $validated['respon_kepala_sekolah'],
            'status' => $validated['status'],
            'responded_at' => Carbon::now(),
        ]);

        return back()->with('success', 'Respon tindak lanjut supervisi berhasil dikirim.');
    }

    public function pengawasPembina(Request $request): View
    {
        $context = $this->pembinaContext($request->user(), 'summary');
        $classRows = $this->summaryService->getClassPerformanceRows();
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        if ($search !== '') {
            $classRows = $classRows->filter(function (array $row) use ($search): bool {
                return str_contains(mb_strtolower((string) ($row['nama'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($row['wali_kelas'] ?? '')), $search);
            })->values();
        }
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;
        $page = max(1, (int) $request->query('page', 1));
        $paginatedRows = new LengthAwarePaginator(
            $classRows->forPage($page, $perPage)->values(),
            $classRows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('portal.pengawas-pembina.index', [
            ...$context,
            'summary' => $this->summaryService->getExecutiveSummary(),
            'classRows' => $paginatedRows,
        ]);
    }

    public function pengawasPembinaGrafik(Request $request): View
    {
        $context = $this->pembinaContext($request->user(), 'grafik');

        return view('portal.pengawas-pembina.grafik', [
            ...$context,
            'classRows' => $this->summaryService->getClassPerformanceRows(),
        ]);
    }

    public function pengawasPembinaRaporKarakter(Request $request): View
    {
        $context = $this->pembinaContext($request->user(), 'rapor-karakter');
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);
        $kelasId = $request->integer('kelas_id') ?: null;

        $wakaUser = User::where('role', 'waka_akademik')->where('is_active', true)->first(['name', 'nomor_induk']);
        $pembinaUser = $request->user()->role === 'pengawas_pembina'
            ? $request->user()
            : User::where('role', 'pengawas_pembina')->where('is_active', true)->first(['name', 'nomor_induk']);

        $reports = $this->summaryService->getCharacterReports($kelasId, 100);
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        if ($search !== '') {
            $reports = $reports->filter(function ($rep) use ($search): bool {
                $haystack = implode(' ', [
                    (string) ($rep->user?->name ?? ''),
                    (string) ($rep->user?->nis ?? ''),
                    (string) ($rep->user?->nomor_induk ?? ''),
                    (string) ($rep->user?->kelas?->nama ?? ''),
                    (string) ($rep->ujian?->judul ?? ''),
                    (string) ($rep->predikat ?? ''),
                    (string) ($rep->catatan_manual ?? ''),
                    (string) ($rep->catatan_deskripsi ?? ''),
                ]);

                return str_contains(mb_strtolower($haystack), $search);
            })->values();
        }
        $perPage = in_array((int) $request->query('per_page', 25), [10, 15, 25, 50, 100], true)
            ? (int) $request->query('per_page', 25)
            : 25;
        $page = max(1, (int) $request->query('page', 1));
        $paginatedReports = new LengthAwarePaginator(
            $reports->forPage($page, $perPage)->values(),
            $reports->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('portal.pengawas-pembina.rapor-karakter', [
            ...$context,
            'kelasList' => $kelasList,
            'selectedKelasId' => $kelasId,
            'reports' => $paginatedReports,
            'printLeftRole' => 'Waka Kesiswaan',
            'printLeftName' => $wakaUser?->name ?: 'Waka Kesiswaan',
            'printLeftNip' => $wakaUser?->nomor_induk ?: '-',
            'printRightRole' => 'Pengawas Pembina',
            'printRightName' => $pembinaUser?->name ?: 'Pengawas Pembina',
            'printRightNip' => $pembinaUser?->nomor_induk ?: '-',
        ]);
    }

    public function pengawasPembinaPembinaan(Request $request): View
    {
        $context = $this->pembinaContext($request->user(), 'pembinaan');
        $notes = SupervisionNote::with(['pengawas:id,name', 'kepalaSekolah:id,name'])
            ->latest('id')
            ->limit(30)
            ->get();

        return view('portal.pengawas-pembina.pembinaan', [
            ...$context,
            'notes' => $notes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function pembinaContext(User $user, string $activeTab): array
    {
        abort_unless(in_array($user->role, ['pengawas_pembina', 'admin'], true), 403);

        $pembinaUser = $user->role === 'pengawas_pembina'
            ? $user
            : User::where('role', 'pengawas_pembina')->where('is_active', true)->first(['name', 'nomor_induk']);

        return [
            'portalTitle' => 'Pengawas Pembina (Dinas Pendidikan)',
            'portalSubtitle' => $user->name.' • Executive Summary & Pembinaan',
            'printLeftRole' => 'Pengawas Pembina',
            'printLeftName' => $pembinaUser?->name ?: $user->name,
            'printLeftNip' => $pembinaUser?->nomor_induk ?: '-',
            'printRightRole' => 'Kepala Sekolah',
            'printRightName' => CbtSetting::get('headmaster_name', 'Kepala Sekolah'),
            'printRightNip' => CbtSetting::get('headmaster_nip') ?: '-',
            'navLinks' => [
                ['label' => 'Executive Summary', 'url' => route('portal.pengawas-pembina'), 'active' => $activeTab === 'summary'],
                ['label' => 'Grafik Analitik', 'url' => route('portal.pengawas-pembina.grafik'), 'active' => $activeTab === 'grafik'],
                ['label' => 'Rapor Karakter', 'url' => route('portal.pengawas-pembina.rapor-karakter'), 'active' => $activeTab === 'rapor-karakter'],
                ['label' => 'Pembinaan', 'url' => route('portal.pengawas-pembina.pembinaan'), 'active' => $activeTab === 'pembinaan'],
            ],
        ];
    }

    public function storeSupervision(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['pengawas_pembina', 'admin'], true), 403);

        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:50'],
            'judul' => ['required', 'string', 'max:180'],
            'catatan_pengawas' => ['required', 'string', 'max:2000'],
        ]);

        SupervisionNote::create([
            'pengawas_id' => $user->id,
            'kategori' => $validated['kategori'],
            'judul' => $validated['judul'],
            'catatan_pengawas' => $validated['catatan_pengawas'],
            'status' => 'terkirim',
        ]);

        return back()->with('success', 'Catatan pembinaan berhasil dikirim ke Kepala Sekolah.');
    }

    public function exportPembinaCsv(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['pengawas_pembina', 'admin'], true), 403);

        $classRows = $this->summaryService->getClassPerformanceRows();
        $header = ['Kelas', 'Tingkat', 'Wali Kelas', 'Jumlah Siswa', 'Ujian Selesai', 'Rata-rata Nilai CBT', 'Total Pelanggaran', 'Rata-rata Integritas'];

        $rows = [];
        foreach ($classRows as $row) {
            $rows[] = [
                $row['nama'],
                $row['tingkat'],
                $row['wali_kelas'],
                $row['siswas_count'],
                $row['attempts_count'],
                $row['avg_score'] ?? '',
                $row['total_violations'],
                $row['avg_integritas'] ?? '',
            ];
        }

        return Excel::download(new SimpleArrayExport($header, $rows, 'Rekap Pembina'), 'rekap-pengawas-pembina.xlsx');
    }
}
