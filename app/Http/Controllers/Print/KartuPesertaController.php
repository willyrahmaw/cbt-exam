<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;

class KartuPesertaController extends Controller
{
    /**
     * Tampilan Cetak Dokumen Kartu Peserta Ujian (Print-ready A4 Grid)
     */
    public function printView(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'guru', 'pengawas'], true)) {
            abort(403);
        }

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $selectedKelasId = $request->query('kelas_id') ?: $kelasList->first()?->id;
        $studentIds = $request->query('student_ids');
        $showPassword = $request->boolean('show_password', true);
        $showNomorInduk = $request->boolean('show_nomor_induk', true);

        $query = User::with('kelas')
            ->where('role', 'siswa')
            ->when($selectedKelasId, fn ($q) => $q->where('kelas_id', $selectedKelasId));

        if (! empty($studentIds)) {
            $ids = is_array($studentIds) ? $studentIds : explode(',', $studentIds);
            $query->whereIn('id', $ids);
        }

        $students = $query->orderBy('name')->get();
        $selectedKelas = $kelasList->firstWhere('id', $selectedKelasId);

        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;

        $returnUrl = match ($user->role) {
            'admin' => route('admin.cetak.kartu-peserta'),
            'pengawas' => route('pengawas.cetak.kartu-peserta'),
            default => route('guru.cetak.kartu-peserta'),
        };

        return view('print.kartu-peserta', compact(
            'kelasList',
            'selectedKelasId',
            'selectedKelas',
            'students',
            'showPassword',
            'showNomorInduk',
            'schoolName',
            'schoolAddress',
            'schoolLogo',
            'returnUrl'
        ));
    }

    /**
     * Tampilan Cetak Kartu Peserta Mandiri oleh Siswa
     */
    public function printSiswaSelf(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat mengakses fitur ini.');
        }

        $user->load('kelas');
        $students = collect([$user]);
        $selectedKelas = $user->kelas;
        $selectedKelasId = $user->kelas_id;
        $kelasList = $selectedKelas ? collect([$selectedKelas]) : collect();
        $showPassword = false;
        $showNomorInduk = true;
        $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
        $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
        $schoolLogo = CbtSetting::get('school_logo') ?: null;
        $returnUrl = route('siswa.dashboard');

        return view('print.kartu-peserta', compact(
            'kelasList',
            'selectedKelasId',
            'selectedKelas',
            'students',
            'showPassword',
            'showNomorInduk',
            'schoolName',
            'schoolAddress',
            'schoolLogo',
            'returnUrl'
        ));
    }
}
