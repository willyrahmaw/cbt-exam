<?php

namespace App\Http\Controllers\Portal;

use App\Exports\SimpleArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AbsensiPiketDetail;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\SupervisionNote;
use App\Models\User;
use App\Services\AcademicSummaryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExecutivePortalController extends Controller
{
    public function __construct(
        private readonly AcademicSummaryService $summaryService,
    ) {}

    public function orangTua(Request $request): View
    {
        $studentId = $request->session()->get('parent_portal_student_id');
        $student = $studentId
            ? User::with('kelas')->where('role', 'siswa')->find($studentId)
            : null;

        $attempts = collect();
        $characterReports = collect();
        $gradebookEntries = collect();
        $attendanceSummary = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0, 'total' => 0];
        $recentAbsences = collect();

        if ($student) {
            $attempts = ExamAttempt::with('ujian.mataPelajaran')
                ->where('user_id', $student->id)
                ->whereIn('status', ['selesai', 'waktu_habis'])
                ->latest('finished_at')
                ->get();

            $characterReports = ExamCharacterReport::with('ujian')
                ->where('user_id', $student->id)
                ->latest('id')
                ->get();

            $gradebookEntries = GradebookEntry::with('gradebook.mataPelajaran')
                ->where('siswa_id', $student->id)
                ->latest('id')
                ->get();

            $attendanceCounts = AbsensiPiketDetail::where('siswa_id', $student->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $attendanceSummary = [
                'H' => (int) ($attendanceCounts['H'] ?? 0),
                'S' => (int) ($attendanceCounts['S'] ?? 0),
                'I' => (int) ($attendanceCounts['I'] ?? 0),
                'A' => (int) ($attendanceCounts['A'] ?? 0),
            ];
            $attendanceSummary['total'] = array_sum($attendanceSummary);

            $recentAbsences = AbsensiPiketDetail::with('header:id,tanggal,catatan')
                ->where('siswa_id', $student->id)
                ->whereIn('status', ['S', 'I', 'A'])
                ->latest('id')
                ->take(5)
                ->get();
        }

        return view('portal.orang-tua.index', [
            'portalTitle' => 'Pemantauan Orang Tua',
            'portalSubtitle' => $student ? "Siswa: {$student->name} (Kelas ".($student->kelas?->nama ?? '-').')' : 'Masuk menggunakan NIS / No. Peserta & PIN Anak',
            'student' => $student,
            'attempts' => $attempts,
            'characterReports' => $characterReports,
            'gradebookEntries' => $gradebookEntries,
            'attendanceSummary' => $attendanceSummary,
            'recentAbsences' => $recentAbsences,
        ]);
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
                    ->orWhere('nomor_peserta', $identifier);
            })
            ->first();

        $expectedPin = $student?->parent_access_code ?: $student?->nomor_induk;

        if (! $student || ! $expectedPin || $pin !== (string) $expectedPin) {
            RateLimiter::hit($throttleKey, 60);

            return back()->with('error', 'NIS / No. Peserta atau PIN Akses Orang Tua tidak cocok.');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put('parent_portal_student_id', $student->id);

        return redirect()->route('portal.orang-tua')->with('success', "Berhasil terhubung ke data {$student->name}.");
    }

    public function orangTuaLogout(Request $request): RedirectResponse
    {
        $request->session()->forget('parent_portal_student_id');

        return redirect()->route('portal.orang-tua');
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

        return view('portal.pengawas-pembina.index', [
            ...$context,
            'summary' => $this->summaryService->getExecutiveSummary(),
            'classRows' => $this->summaryService->getClassPerformanceRows(),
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

        return view('portal.pengawas-pembina.rapor-karakter', [
            ...$context,
            'kelasList' => $kelasList,
            'selectedKelasId' => $kelasId,
            'reports' => $this->summaryService->getCharacterReports($kelasId, 100),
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
