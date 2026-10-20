<?php

use App\Models\ExamAttempt;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$attemptId = $argv[1] ?? 1;
$attempt = ExamAttempt::find($attemptId);
if ($attempt) {
    $attempt->status = 'berlangsung';
    $attempt->device_id = null;
    $attempt->started_at = Carbon::now()->subMinutes(5);
    $attempt->finished_at = null;
    $attempt->save();
    if ($attempt->ujian) {
        $attempt->ujian->update(['waktu_selesai' => Carbon::now()->addHours(3)]);
    }
}
