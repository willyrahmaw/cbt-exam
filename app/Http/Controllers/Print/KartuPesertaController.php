<?php

namespace App\Http\Controllers\Print;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\User;
use App\Support\QrCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;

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

        /** @var Collection<int, User> $students */
        $students = $query->orderBy('name')->get();
        $qrCodes = $this->buildStudentQrCodes($students);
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
            'qrCodes',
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
        $qrCodes = $this->buildStudentQrCodes($students);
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
            'qrCodes',
            'showPassword',
            'showNomorInduk',
            'schoolName',
            'schoolAddress',
            'schoolLogo',
            'returnUrl'
        ));
    }

    /**
     * @param  Collection<int, User>  $students
     * @return array<int, string>
     */
    private function buildStudentQrCodes(Collection $students): array
    {
        $qrCodes = [];

        foreach ($students as $student) {
            $username = (string) ($student->nomor_induk ?: $student->email);
            $password = $student->getPrintablePassword();
            $token = Crypt::encryptString((string) json_encode([
                'u' => $username,
                'p' => $password,
            ]));

            $qrCodes[(int) $student->id] = QrCodeHelper::toSvgDataUri(route('login', ['qr' => $token]));
        }

        return $qrCodes;
    }
}
