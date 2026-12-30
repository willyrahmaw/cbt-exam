<?php

/**
 * Siapkan data simulasi Load Test Pemilos E-Voting 665 siswa (terisolasi dari pemilihan asli).
 *
 * Cara pakai:
 *   php tests/k6/prepare-pemilos-665.php          -> Buat / reset event uji 665 pemilih + tulis JSON
 *   php tests/k6/prepare-pemilos-665.php --cleanup -> Hapus event & akun siswa simulasi setelah selesai
 */

use App\Models\Kelas;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require_once __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const EVENT_TITLE = '[LOADTEST-665] Simulasi Pemilos Serentak';
const VOTER_COUNT = 665;
const NIS_PREFIX = 'LT665-';

$isCleanup = in_array('--cleanup', $argv, true);
$outputPath = __DIR__.'/data/pemilos-665-voters.json';

if ($isCleanup) {
    DB::transaction(function (): void {
        $events = PemilosEvent::where('judul', EVENT_TITLE)->get();
        foreach ($events as $event) {
            PemilosVote::where('event_id', $event->id)->delete();
            PemilosVoter::where('event_id', $event->id)->delete();
            PemilosDpt::where('event_id', $event->id)->delete();
            PemilosKandidat::where('event_id', $event->id)->delete();
            $event->delete();
        }
        User::where('nis', 'like', NIS_PREFIX.'%')->delete();
    });

    if (file_exists($outputPath)) {
        @unlink($outputPath);
    }

    echo "Cleanup selesai. Event & {$VOTER_COUNT} akun simulasi dihapus.\n";
    exit(0);
}

$kelas = Kelas::orderBy('tingkat')->orderBy('nama')->first();
if (! $kelas) {
    $kelas = Kelas::create(['nama' => 'X LOADTEST', 'tingkat' => 10]);
}

$passwordHash = Hash::make('loadtest123');
$votersPayload = [];
$event = null;
$kandidatIds = [];

DB::transaction(function () use ($kelas, $passwordHash, &$event, &$kandidatIds, &$votersPayload): void {
    // Hapus sisa run sebelumnya agar selalu fresh & semua token belum dipakai
    $oldEvents = PemilosEvent::where('judul', EVENT_TITLE)->get();
    foreach ($oldEvents as $old) {
        PemilosVote::where('event_id', $old->id)->delete();
        PemilosVoter::where('event_id', $old->id)->delete();
        PemilosDpt::where('event_id', $old->id)->delete();
        PemilosKandidat::where('event_id', $old->id)->delete();
        $old->delete();
    }

    $event = PemilosEvent::create([
        'judul' => EVENT_TITLE,
        'tahun_pelajaran' => '2026/2027',
        'status' => 'aktif',
        'target_pemilih' => 'siswa',
        'login_mode' => 'token',
        'tampilkan_hasil_live' => true,
        'allow_abstain' => false,
        'mulai_pada' => now()->subHour(),
        'selesai_pada' => now()->addHours(6),
    ]);

    for ($no = 1; $no <= 3; $no++) {
        $kandidat = PemilosKandidat::create([
            'event_id' => $event->id,
            'no_urut' => $no,
            'nama_ketua' => "Paslon Uji {$no}",
            'nama_wakil' => "Wakil Uji {$no}",
            'tagline' => "Simulasi Load Test Paslon {$no}",
        ]);
        $kandidatIds[] = $kandidat->id;
    }

    for ($i = 1; $i <= VOTER_COUNT; $i++) {
        $nis = sprintf('%s%04d', NIS_PREFIX, $i);
        $email = sprintf('lt665.%04d@loadtest.local', $i);

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => "Pemilih Uji {$i}",
                'role' => 'siswa',
                'nis' => $nis,
                'nomor_induk' => $nis,
                'kelas_id' => $kelas->id,
                'is_active' => true,
                'password' => $passwordHash,
            ]
        );

        $token = strtoupper(Str::random(6));
        PemilosDpt::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'token' => $token,
            'is_eligible' => true,
            'is_voted' => false,
        ]);

        $votersPayload[] = [
            'nis' => $nis,
            'token' => $token,
        ];
    }
});

if (! is_dir(dirname($outputPath))) {
    mkdir(dirname($outputPath), 0775, true);
}

file_put_contents($outputPath, json_encode([
    'event_id' => $event->id,
    'event_title' => EVENT_TITLE,
    'kandidat_ids' => $kandidatIds,
    'voter_count' => count($votersPayload),
    'voters' => $votersPayload,
], JSON_PRETTY_PRINT));

echo "OK! Siap untuk load test Pemilos.\n";
echo "Event ID   : {$event->id}\n";
echo 'Total DPT  : '.count($votersPayload)."\n";
echo "File JSON  : {$outputPath}\n";
echo "\nJalankan k6:\n";
echo "  k6 run -e BASE_URL=https://domain-anda.test tests/k6/07-pemilos-simulation-665.js\n";
echo "\nSetelah selesai (hapus data simulasi):\n";
echo "  php tests/k6/prepare-pemilos-665.php --cleanup\n";
