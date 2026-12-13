<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
use App\Services\DynamicQuestionService;
use Illuminate\Http\Request;

class DokumenUjianController extends Controller
{
    /**
     * Cetak Berita Acara Pelaksanaan Ujian (A4 Print-Ready)
     */
    public function beritaAcara(Request $request, Ujian $ujian)
    {
        // Otorisasi: Admin, Pengawas, atau Guru pemilik ujian
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru', 'pengawas'], true)) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }

        $ujian->load(['mataPelajaran', 'guru', 'kelas']);

        // Ambil data statistik peserta
        $kelasIds = $ujian->kelas->pluck('id')->toArray();
        $totalSiswaTerdaftar = User::where('role', 'siswa')
            ->whereIn('kelas_id', $kelasIds)
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->count();

        $attempts = ExamAttempt::with('user.kelas')
            ->where('ujian_id', $ujian->id)
            ->get();

        $jumlahHadir = $attempts->whereIn('status', ['berlangsung', 'selesai', 'waktu_habis', 'dilanggar'])->unique('user_id')->count();
        $jumlahTidakHadir = max(0, $totalSiswaTerdaftar - $jumlahHadir);

        $pelanggaranAttempts = $attempts->where('violation_count', '>', 0);

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', '2026/2027');
        $semester = CbtSetting::get('semester', 'Ganjil');
        $headmasterName = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'pengawas' => route('pengawas.ujian.monitoring', $ujian),
            default => route('guru.ujian.monitoring', $ujian),
        };

        return view('print.berita-acara', compact(
            'ujian',
            'totalSiswaTerdaftar',
            'jumlahHadir',
            'jumlahTidakHadir',
            'pelanggaranAttempts',
            'schoolName',
            'schoolAddress',
            'academicYear',
            'semester',
            'headmasterName',
            'schoolLogo',
            'returnUrl'
        ));
    }

    /**
     * Cetak Daftar Hadir Peserta Ujian (A4 Print-Ready dengan kolom tanda tangan)
     */
    public function daftarHadir(Request $request, Ujian $ujian)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru', 'pengawas'], true)) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }

        $ujian->load(['mataPelajaran', 'guru', 'kelas']);
        $kelasIds = $ujian->kelas->pluck('id')->toArray();

        // Ambil filter kelas jika ada
        $selectedKelasId = $request->query('kelas_id');
        $query = User::with(['kelas', 'attempts' => fn ($q) => $q->where('ujian_id', $ujian->id)->latest()])
            ->where('role', 'siswa')
            ->whereIn('kelas_id', $selectedKelasId ? [$selectedKelasId] : $kelasIds)
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->orderBy('kelas_id')
            ->orderBy('name');

        $students = $query->get();

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', '2026/2027');
        $semester = CbtSetting::get('semester', 'Ganjil');
        $headmasterName = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'pengawas' => route('pengawas.ujian.monitoring', $ujian),
            default => route('guru.ujian.monitoring', $ujian),
        };

        return view('print.daftar-hadir', compact(
            'ujian',
            'students',
            'selectedKelasId',
            'schoolName',
            'schoolAddress',
            'academicYear',
            'semester',
            'headmasterName',
            'schoolLogo',
            'returnUrl'
        ));
    }

    /**
     * Cetak Naskah Soal Ujian (Print-Ready A4 dengan Pilihan 1 Kolom atau 2 Kolom)
     */
    public function cetakSoal(Request $request, Ujian $ujian)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru'])) {
            abort(403, 'Akses naskah soal hanya diperuntukkan bagi Guru dan Administrator.');
        }

        if ($user->role === 'guru' && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses naskah soal ujian ini.');
        }

        $ujian->load([
            'mataPelajaran',
            'guru',
            'kelas',
            'soals' => fn ($q) => $q->with(['opsi', 'wacana'])->orderBy('ujian_soal.urutan'),
        ]);

        // Render sampel deterministik di memori untuk naskah cetak jika terdapat soal dinamis
        $dynService = app(DynamicQuestionService::class);
        foreach ($ujian->soals as $soal) {
            if ($soal->isDynamic() && ! empty($soal->param_config)) {
                try {
                    $sampleParams = $dynService->generateParams(
                        (array) $soal->param_config,
                        ($ujian->id * 1000) + $soal->id,
                        $soal->opsi->pluck('teks')->filter()->values()->all()
                    );
                    $soal->pertanyaan = $dynService->renderText($soal->pertanyaan, $sampleParams);
                    if (! empty($soal->kunci_jawaban_singkat)) {
                        $soal->kunci_jawaban_singkat = $dynService->renderText($soal->kunci_jawaban_singkat, $sampleParams);
                    }
                    if (! empty($soal->pembahasan)) {
                        $soal->pembahasan = $dynService->renderText($soal->pembahasan, $sampleParams);
                    }
                    foreach ($soal->opsi as $op) {
                        $op->teks = $dynService->renderText($op->teks, $sampleParams);
                        if (! empty($op->pair_teks)) {
                            $op->pair_teks = $dynService->renderText($op->pair_teks, $sampleParams);
                        }
                    }
                } catch (\Throwable) {
                    // Biarkan teks template asli jika sampel gagal
                }
            }
        }

        $layout = in_array((string) $request->query('layout', '1'), ['1', '2'])
            ? (string) $request->query('layout', '1')
            : '1';

        $showKunci = $request->boolean('show_kunci', false);
        $showPoin = $request->boolean('show_poin', true);
        $showKop = $request->boolean('show_kop', true);
        $fontSize = in_array((string) $request->query('font_size', 'md'), ['sm', 'md', 'lg'])
            ? (string) $request->query('font_size', 'md')
            : 'md';

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', date('Y').'/'.(date('Y') + 1));
        $semester = CbtSetting::get('semester', 'Ganjil');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'pengawas' => route('pengawas.ujian.monitoring', $ujian),
            default => route('guru.ujian.monitoring', $ujian),
        };

        return view('print.naskah-soal', compact(
            'ujian',
            'layout',
            'showKunci',
            'showPoin',
            'showKop',
            'fontSize',
            'schoolName',
            'schoolAddress',
            'academicYear',
            'semester',
            'schoolLogo',
            'returnUrl'
        ));
    }
}
