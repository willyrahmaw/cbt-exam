<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\PemilosDpt;
use App\Models\PemilosEvent;
use App\Models\PemilosKandidat;
use App\Models\PemilosVote;
use App\Models\PemilosVoter;
use App\Models\User;
use Illuminate\Database\Seeder;

class PemilosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $academicYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $adminId = User::where('role', 'admin')->value('id');

        $event = PemilosEvent::firstOrCreate(
            [
                'judul' => "Pemilos Ketua & Wakil Ketua OSIS {$academicYear}",
            ],
            [
                'tahun_pelajaran' => $academicYear,
                'deskripsi' => 'Pemilihan Umum Ketua dan Wakil Ketua OSIS secara digital, jujur, adil, dan rahasia (LUBERJURDIL).',
                'waktu_mulai' => now()->subHours(2),
                'waktu_selesai' => now()->addDays(2),
                'status' => 'aktif',
                'target_pemilih' => 'siswa',
                'login_mode' => 'both',
                'tampilkan_hasil_live' => true,
                'allow_abstain' => false,
                'created_by' => $adminId,
            ]
        );

        $paslonData = [
            [
                'no_urut' => 1,
                'nama_ketua' => 'Raka Pratama',
                'kelas_ketua' => 'XI MIPA 1',
                'nama_wakil' => 'Nadia Putri Lestari',
                'kelas_wakil' => 'X MIPA 2',
                'tagline' => 'Sinergi Kreatif, Prestasi Tanpa Batas',
                'visi' => 'Mewujudkan OSIS yang aktif, kolaboratif, dan menjadi wadah pengembangan bakat seluruh siswa.',
                'misi' => "1. Menghidupkan kembali kegiatan literasi & kelas kreatif.\n2. Memperkuat koordinasi antar ekstrakurikuler.\n3. Mengadakan event olahraga & seni rutin tiap semester.",
            ],
            [
                'no_urut' => 2,
                'nama_ketua' => 'Dimas Aditya',
                'kelas_ketua' => 'XI IPS 1',
                'nama_wakil' => 'Aulia Rahman',
                'kelas_wakil' => 'X IPS 2',
                'tagline' => 'Disiplin, Peduli, dan Berintegritas',
                'visi' => 'Membangun lingkungan sekolah yang tertib, bersih, ramah, dan berprestasi.',
                'misi' => "1. Menjalankan program Jumat Bersih & Bank Sampah sekolah.\n2. Membuka kotak aspirasi digital bagi seluruh siswa.\n3. Meningkatkan budaya disiplin dan saling menghargai.",
            ],
            [
                'no_urut' => 3,
                'nama_ketua' => 'Citra Maharani',
                'kelas_ketua' => 'XI MIPA 2',
                'nama_wakil' => 'Fajar Nugroho',
                'kelas_wakil' => 'X MIPA 1',
                'tagline' => 'Inovasi Digital untuk Sekolah Masa Depan',
                'visi' => 'Menjadikan OSIS adaptif terhadap teknologi serta dekat dengan aspirasi generasi muda.',
                'misi' => "1. Digitalisasi publikasi kegiatan dan mading sekolah.\n2. Mengadakan workshop teknologi & kepemimpinan.\n3. Memperkuat program peduli sosial & kewirausahaan siswa.",
            ],
        ];

        $kandidats = collect();
        foreach ($paslonData as $item) {
            $kandidats->push(PemilosKandidat::firstOrCreate(
                [
                    'event_id' => $event->id,
                    'no_urut' => $item['no_urut'],
                ],
                $item
            ));
        }

        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'nis', 'nomor_induk']);

        if ($students->isEmpty()) {
            $this->command?->warn('Tidak ada siswa aktif untuk dimasukkan ke DPT Pemilos.');

            return;
        }

        $usedTokens = PemilosDpt::where('event_id', $event->id)
            ->whereNotNull('token')
            ->pluck('token')
            ->flip()
            ->all();

        $samplePanitia = $students->first();
        if ($samplePanitia && ! $samplePanitia->is_panitia_pemilos) {
            User::whereKey($samplePanitia->id)->update(['is_panitia_pemilos' => true]);
        }

        $addedDpt = 0;
        $addedVotes = 0;
        $targetVoteCount = (int) floor($students->count() * 0.65);

        foreach ($students as $index => $student) {
            $dpt = PemilosDpt::where('event_id', $event->id)
                ->where('user_id', $student->id)
                ->first();

            if (! $dpt) {
                do {
                    $token = PemilosDpt::generateReadableToken(6);
                } while (isset($usedTokens[$token]));
                $usedTokens[$token] = 1;

                $dpt = PemilosDpt::create([
                    'event_id' => $event->id,
                    'user_id' => $student->id,
                    'token' => $token,
                    'is_eligible' => true,
                    'is_voted' => false,
                ]);
                $addedDpt++;
            }

            if ($index < $targetVoteCount && ! $dpt->is_voted && $kandidats->isNotEmpty()) {
                $existsVoter = PemilosVoter::where('event_id', $event->id)
                    ->where('user_id', $student->id)
                    ->exists();

                if (! $existsVoter) {
                    $weightedPool = [0, 0, 0, 1, 1, 2, 2, 2, 2, 0];
                    $pickIndex = $weightedPool[$index % count($weightedPool)] % $kandidats->count();
                    $picked = $kandidats->get($pickIndex);
                    $votedAt = now()->subMinutes(random_int(5, 180));

                    PemilosVoter::create([
                        'event_id' => $event->id,
                        'user_id' => $student->id,
                        'login_via' => $index % 2 === 0 ? 'token' : 'sso',
                        'voted_at' => $votedAt,
                        'ip_address' => '127.0.0.1',
                    ]);

                    PemilosVote::create([
                        'event_id' => $event->id,
                        'kandidat_id' => $picked->id,
                        'voted_at' => $votedAt,
                    ]);

                    $dpt->update([
                        'is_voted' => true,
                        'voted_at' => $votedAt,
                        'token_used_at' => $index % 2 === 0 ? $votedAt : null,
                    ]);

                    $addedVotes++;
                }
            }
        }

        $this->command?->info("PemilosSeeder selesai: Event \"{$event->judul}\" ({$kandidats->count()} paslon, +{$addedDpt} DPT baru, +{$addedVotes} suara simulasi).");
    }
}
