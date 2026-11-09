<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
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
        if (! in_array($user->role, ['admin', 'guru'])) {
            abort(403);
        }

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $selectedKelasId = $request->query('kelas_id') ?: $kelasList->first()?->id;
        $studentIds = $request->query('student_ids');
        $showPassword = $request->boolean('show_password', true);

        $query = User::with('kelas')
            ->where('role', 'siswa')
            ->when($selectedKelasId, fn ($q) => $q->where('kelas_id', $selectedKelasId));

        if (! empty($studentIds)) {
            $ids = is_array($studentIds) ? $studentIds : explode(',', $studentIds);
            $query->whereIn('id', $ids);
        }

        $students = $query->orderBy('name')->get();
        $selectedKelas = Kelas::find($selectedKelasId);

        $returnUrl = $user->role === 'admin'
            ? route('admin.cetak.kartu-peserta')
            : route('guru.cetak.kartu-peserta');

        return view('print.kartu-peserta', compact(
            'kelasList',
            'selectedKelasId',
            'selectedKelas',
            'students',
            'showPassword',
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
        $returnUrl = route('siswa.dashboard');

        return view('print.kartu-peserta', compact(
            'kelasList',
            'selectedKelasId',
            'selectedKelas',
            'students',
            'showPassword',
            'returnUrl'
        ));
    }
}
