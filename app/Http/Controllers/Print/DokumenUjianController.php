<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Http\Request;

class DokumenUjianController extends Controller
{
    /**
     * Cetak Berita Acara Pelaksanaan Ujian (A4 Print-Ready)
     */
    public function beritaAcara(Request $request, Ujian $ujian)
    {
        // Otorisasi: Admin atau Guru pemilik ujian
        $user = $request->user();
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses dokumen ujian ini.');
        }

        $ujian->load(['mataPelajaran', 'guru', 'kelas']);

        // Ambil data statistik peserta
        $kelasIds = $ujian->kelas->pluck('id')->toArray();
        $totalSiswaTerdaftar = User::where('role', 'siswa')->whereIn('kelas_id', $kelasIds)->count();

        $attempts = ExamAttempt::with('user.kelas')
            ->where('ujian_id', $ujian->id)
            ->get();

        $jumlahHadir = $attempts->whereIn('status', ['berlangsung', 'selesai', 'waktu_habis', 'dilanggar'])->unique('user_id')->count();
        $jumlahTidakHadir = max(0, $totalSiswaTerdaftar - $jumlahHadir);

        $pelanggaranAttempts = $attempts->where('violation_count', '>', 0);

        return view('print.berita-acara', compact(
            'ujian',
            'totalSiswaTerdaftar',
            'jumlahHadir',
            'jumlahTidakHadir',
            'pelanggaranAttempts'
        ));
    }

    /**
     * Cetak Daftar Hadir Peserta Ujian (A4 Print-Ready dengan kolom tanda tangan)
     */
    public function daftarHadir(Request $request, Ujian $ujian)
    {
        $user = $request->user();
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
            ->orderBy('kelas_id')
            ->orderBy('name');

        $students = $query->get();

        return view('print.daftar-hadir', compact('ujian', 'students', 'selectedKelasId'));
    }

    /**
     * Cetak Naskah Soal Ujian (Print-Ready A4 dengan Pilihan 1 Kolom atau 2 Kolom)
     */
    public function cetakSoal(Request $request, Ujian $ujian)
    {
        $user = $request->user();
        if ($user->role === 'guru' && $ujian->guru_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengakses naskah soal ujian ini.');
        }

        $ujian->load([
            'mataPelajaran',
            'guru',
            'kelas',
            'soals' => fn ($q) => $q->with('opsi')->orderBy('ujian_soal.urutan'),
        ]);

        if ($user->role === 'siswa') {
            $kelasIds = $ujian->kelas->pluck('id')->toArray();
            if (! $user->kelas_id || ! in_array($user->kelas_id, $kelasIds)) {
                abort(403, 'Ujian ini tidak dialokasikan untuk kelas Anda.');
            }
        }

        $isSiswa = ($user->role === 'siswa');

        $layout = in_array((string) $request->query('layout', '1'), ['1', '2'])
            ? (string) $request->query('layout', '1')
            : '1';

        // Siswa tidak boleh melihat kunci jawaban
        $showKunci = $isSiswa ? false : $request->boolean('show_kunci', false);
        $showPoin = $request->boolean('show_poin', true);
        $showKop = $request->boolean('show_kop', true);
        $fontSize = in_array((string) $request->query('font_size', 'md'), ['sm', 'md', 'lg'])
            ? (string) $request->query('font_size', 'md')
            : 'md';

        $schoolName = CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $academicYear = CbtSetting::get('academic_year', date('Y').'/'.(date('Y') + 1));
        $semester = CbtSetting::get('semester', 'Ganjil');

        $returnUrl = match ($user->role) {
            'admin' => route('admin.monitoring'),
            'guru' => route('guru.ujian.monitoring', $ujian),
            'siswa' => route('siswa.ujian.index'),
            default => url('/'),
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
            'isSiswa',
            'returnUrl'
        ));
    }
}
