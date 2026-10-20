<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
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
}
