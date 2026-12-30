<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\UjianRuang;
use App\Models\UjianRuangSiswa;
use App\Models\User;
use App\Services\DynamicQuestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DokumenUjianController extends Controller
{
    /**
     * Cetak Berita Acara Pelaksanaan Ujian (A4 Print-Ready)
     */
    public function beritaAcara(Request $request, Ujian $ujian)
    {
        // Otorisasi: Admin, Pengawas, Guru pemilik ujian, atau Guru yang ditugaskan mengawas ruang
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru', 'pengawas'], true) || ! $user->canModule('administrasi_ujian', 'read')) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }
        $isSekretaris = $user->isSekretarisAkademik();
        $isAssignedGuru = $user->role === 'guru'
            && UjianRuang::where('ujian_id', $ujian->id)->where('pengawas_id', $user->id)->exists();
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id && ! $isAssignedGuru && ! $isSekretaris) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }

        $ujian->load(['mataPelajaran', 'guru', 'kelas']);
        $pengawasContext = $this->resolvePengawasContext($request, $ujian);
        $selectedRuang = $pengawasContext['selectedRuang'];
        $ujianRuangs = $pengawasContext['ujianRuangs'];

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', '2026/2027');
        $semester = CbtSetting::get('semester', 'Ganjil');
        $headmasterName = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        if ($request->boolean('all_rooms') && $ujianRuangs->isNotEmpty()) {
            $kelasIds = $ujian->kelas->pluck('id')->toArray();
            $allAttempts = ExamAttempt::where('ujian_id', $ujian->id)->get();
            $roomBundles = $ujianRuangs->map(function (UjianRuang $ur) use ($kelasIds, $ujian, $allAttempts): array {
                $siswaIds = UjianRuangSiswa::where('ujian_ruang_id', $ur->id)->pluck('siswa_id')->all();
                $total = User::where('role', 'siswa')
                    ->whereIn('kelas_id', $kelasIds)
                    ->whereIn('id', $siswaIds ?: [0])
                    ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
                    ->count();
                $hadir = $allAttempts
                    ->whereIn('user_id', $siswaIds ?: [0])
                    ->whereIn('status', ['berlangsung', 'selesai', 'waktu_habis', 'dilanggar'])
                    ->unique('user_id')
                    ->count();

                return [
                    'ruang' => $ur,
                    'pengawas' => $ur->pengawas,
                    'total' => $total,
                    'hadir' => $hadir,
                    'tidak_hadir' => max(0, $total - $hadir),
                ];
            });

            return view('print.berita-acara-all-rooms', compact(
                'ujian',
                'roomBundles',
                'schoolName',
                'schoolAddress',
                'academicYear',
                'semester',
                'headmasterName',
                'schoolLogo'
            ));
        }

        $ruangSiswaIds = $selectedRuang
            ? UjianRuangSiswa::where('ujian_ruang_id', $selectedRuang->id)->pluck('siswa_id')->all()
            : null;

        // Ambil data statistik peserta
        $kelasIds = $ujian->kelas->pluck('id')->toArray();
        $totalSiswaTerdaftar = User::where('role', 'siswa')
            ->whereIn('kelas_id', $kelasIds)
            ->when($ruangSiswaIds !== null, fn ($q) => $q->whereIn('id', $ruangSiswaIds ?: [0]))
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->count();

        $attempts = ExamAttempt::with('user.kelas')
            ->where('ujian_id', $ujian->id)
            ->when($ruangSiswaIds !== null, fn ($q) => $q->whereIn('user_id', $ruangSiswaIds ?: [0]))
            ->get();

        $jumlahHadir = $attempts->whereIn('status', ['berlangsung', 'selesai', 'waktu_habis', 'dilanggar'])->unique('user_id')->count();
        $jumlahTidakHadir = max(0, $totalSiswaTerdaftar - $jumlahHadir);

        $pelanggaranAttempts = $attempts->where('violation_count', '>', 0);

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'pengawas' => route('pengawas.ujian.monitoring', $ujian),
            default => $isAssignedGuru
                ? route('pengawas.ujian.monitoring', $ujian)
                : route('guru.ujian.monitoring', $ujian),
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
        ) + $pengawasContext);
    }

    /**
     * Cetak Daftar Hadir Peserta Ujian (A4 Print-Ready dengan kolom tanda tangan)
     */
    public function daftarHadir(Request $request, Ujian $ujian)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru', 'pengawas'], true) || ! $user->canModule('administrasi_ujian', 'read')) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }
        $isAssignedGuru = $user->role === 'guru'
            && UjianRuang::where('ujian_id', $ujian->id)->where('pengawas_id', $user->id)->exists();
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id && ! $isAssignedGuru && ! $user->isSekretarisAkademik()) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }

        $ujian->load(['mataPelajaran', 'guru', 'kelas']);
        $kelasIds = $ujian->kelas->pluck('id')->toArray();
        $pengawasContext = $this->resolvePengawasContext($request, $ujian);
        $selectedRuang = $pengawasContext['selectedRuang'];
        $ujianRuangs = $pengawasContext['ujianRuangs'];

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', '2026/2027');
        $semester = CbtSetting::get('semester', 'Ganjil');
        $headmasterName = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        if ($request->boolean('all_rooms') && $ujianRuangs->isNotEmpty()) {
            $roomBundles = $ujianRuangs->map(function (UjianRuang $ur) use ($kelasIds, $ujian): array {
                $siswaIds = UjianRuangSiswa::where('ujian_ruang_id', $ur->id)->pluck('siswa_id')->all();
                $students = User::with('kelas:id,nama')
                    ->where('role', 'siswa')
                    ->whereIn('kelas_id', $kelasIds)
                    ->whereIn('id', $siswaIds ?: [0])
                    ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
                    ->orderBy('kelas_id')
                    ->orderBy('name')
                    ->get();

                return [
                    'ruang' => $ur,
                    'pengawas' => $ur->pengawas,
                    'students' => $students,
                ];
            });

            return view('print.daftar-hadir-all-rooms', compact(
                'ujian',
                'roomBundles',
                'schoolName',
                'schoolAddress',
                'academicYear',
                'semester',
                'headmasterName',
                'schoolLogo'
            ));
        }

        $ruangSiswaIds = $selectedRuang
            ? UjianRuangSiswa::where('ujian_ruang_id', $selectedRuang->id)->pluck('siswa_id')->all()
            : null;

        // Ambil filter kelas jika ada
        $selectedKelasId = $request->query('kelas_id');
        $query = User::with(['kelas', 'attempts' => fn ($q) => $q->where('ujian_id', $ujian->id)->latest()])
            ->where('role', 'siswa')
            ->whereIn('kelas_id', $selectedKelasId ? [$selectedKelasId] : $kelasIds)
            ->when($ruangSiswaIds !== null, fn ($q) => $q->whereIn('id', $ruangSiswaIds ?: [0]))
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->orderBy('kelas_id')
            ->orderBy('name');

        $students = $query->get();

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'pengawas' => route('pengawas.ujian.monitoring', $ujian),
            default => $isAssignedGuru
                ? route('pengawas.ujian.monitoring', $ujian)
                : route('guru.ujian.monitoring', $ujian),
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
        ) + $pengawasContext);
    }

    /**
     * @return array{pengawasList: Collection<int, User>, selectedPengawas: User|null, ujianRuangs: Collection<int, UjianRuang>, selectedRuang: UjianRuang|null}
     */
    private function resolvePengawasContext(Request $request, ?Ujian $ujian = null): array
    {
        $user = $request->user();
        $pengawasList = User::whereIn('role', ['pengawas', 'guru'])
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'pengawas' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'nomor_induk']);

        $ujianRuangs = $ujian
            ? UjianRuang::with(['ruangUjian:id,kode,nama,jenis', 'pengawas:id,name,role,nomor_induk'])
                ->where('ujian_id', $ujian->id)
                ->when($user && $user->role !== 'admin' && ! $user->isSekretarisAkademik() && ($user->role === 'pengawas' || $ujian->guru_id !== $user->id), fn ($q) => $q->where('pengawas_id', $user->id))
                ->orderBy('sesi')
                ->orderBy('id')
                ->get()
            : collect();

        $requestedRuangId = (int) $request->query('ruang_id', 0);
        if ($requestedRuangId > 0) {
            $selectedRuang = $ujianRuangs->firstWhere('id', $requestedRuangId);
        } elseif ($ujianRuangs->count() === 1 || ($user && $user->role !== 'admin')) {
            $selectedRuang = $ujianRuangs->first();
        } else {
            $selectedRuang = null;
        }

        $requestedPengawasId = (int) $request->query('pengawas_id', 0);
        if ($requestedPengawasId > 0) {
            $selectedPengawas = $pengawasList->firstWhere('id', $requestedPengawasId);
        } elseif ($selectedRuang?->pengawas) {
            $selectedPengawas = $selectedRuang->pengawas;
        } elseif ($user && $user->role === 'pengawas') {
            $selectedPengawas = $user;
        } elseif ($pengawasList->where('role', 'pengawas')->count() === 1) {
            $selectedPengawas = $pengawasList->firstWhere('role', 'pengawas');
        } else {
            $selectedPengawas = null;
        }

        return [
            'pengawasList' => $pengawasList,
            'selectedPengawas' => $selectedPengawas,
            'ujianRuangs' => $ujianRuangs,
            'selectedRuang' => $selectedRuang,
        ];
    }

    /**
     * Cetak Naskah Soal Ujian (Print-Ready A4 dengan Pilihan 1 Kolom atau 2 Kolom)
     */
    public function cetakSoal(Request $request, Ujian $ujian)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru']) || ! $user->canModule('administrasi_ujian', 'read')) {
            abort(403, 'Akses naskah soal hanya diperuntukkan bagi Guru dan Administrator.');
        }

        if ($user->role === 'guru' && $ujian->guru_id !== $user->id && ! $user->isSekretarisAkademik()) {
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
