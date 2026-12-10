<?php

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$admin = User::where('role', 'admin')->first();
$guru = User::where('role', 'guru')->first();
$siswa = User::where('role', 'siswa')->first();

$ujian = Ujian::where('guru_id', $guru?->id)->first() ?? Ujian::first();
$soal = Soal::where('guru_id', $guru?->id)->first() ?? Soal::first();
$penjodohanSoal = Soal::where('guru_id', $guru?->id)->where('tipe', 'penjodohan')->first()
    ?? Soal::where('tipe', 'penjodohan')->first();
$koreksiAttempt = ExamAttempt::whereHas('ujian', fn ($q) => $q->where('guru_id', $guru?->id))->where('needs_grading', true)->first()
    ?? ExamAttempt::whereHas('ujian', fn ($q) => $q->where('guru_id', $guru?->id))->first()
    ?? ExamAttempt::first();

// Pastikan siswa memiliki attempt 'berlangsung' untuk screenshot halaman pengerjaan
$siswaAttempt = ExamAttempt::where('user_id', $siswa?->id)->where('status', 'berlangsung')->first();
if (! $siswaAttempt && $siswa && $ujian) {
    // Cari attempt yang ada atau buat baru
    $existing = ExamAttempt::where('user_id', $siswa->id)->first();
    if ($existing) {
        $existing->status = 'berlangsung';
        $existing->device_id = null;
        $existing->started_at = Carbon::now()->subMinutes(5);
        $existing->save();
        $ujian->update(['waktu_selesai' => Carbon::now()->addHours(3)]);
        $siswaAttempt = $existing;
    }
}

// Sinkronkan seluruh butir soal ujian aktif (termasuk penjodohan) ke attempt siswa
if ($siswaAttempt && $siswaAttempt->ujian) {
    foreach ($siswaAttempt->ujian->soals as $ujianSoal) {
        ExamAnswer::firstOrCreate(
            ['exam_attempt_id' => $siswaAttempt->id, 'soal_id' => $ujianSoal->id],
            ['is_ragu' => false]
        );
    }
}

$data = [
    'admin' => [
        'email' => $admin?->email ?? 'admin@cbt.com',
        'password' => 'password',
    ],
    'guru' => [
        'email' => $guru?->email ?? 'guru.matematika@cbt.com',
        'password' => 'password',
    ],
    'siswa' => [
        'email' => $siswa?->email ?? 'siswa1@cbt.com',
        'password' => 'password',
    ],
    'ujianId' => $ujian?->id ?? 1,
    'soalId' => $soal?->id ?? 1,
    'penjodohanSoalId' => $penjodohanSoal?->id ?? $soal?->id ?? 1,
    'koreksiAttemptId' => $koreksiAttempt?->id ?? 1,
    'siswaAttemptId' => $siswaAttempt?->id ?? 1,
];

echo json_encode($data);
