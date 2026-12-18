<?php

namespace Database\Seeders;

use App\Enums\KategoriEvaluasi;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Database\Seeder;

class FiturTerbaruSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $guruMtk = User::where('email', 'guru.matematika@cbt.com')->first();
        $guruBin = User::where('email', 'guru.bahasa@cbt.com')->first();

        // 1. Tetapkan Koordinator Utama & Koordinator MGMP
        if ($guruMtk) {
            $guruMtk->update([
                'can_access_all_mapel' => true,
                'can_manage_central_exam' => true,
            ]);
        }

        if ($guruBin) {
            $guruBin->update([
                'can_manage_central_exam' => true,
            ]);
        }

        // 1b. Contoh Guru dengan Penugasan 2 Mata Pelajaran & Multi-Kelas (sesuai SK)
        $guruMultiMapel = User::where('email', 'guru.fisika@cbt.com')->first();
        $mapelFis = MataPelajaran::where('kode', 'FIS')->first()
            ?? MataPelajaran::where('nama', 'like', '%Fisika%')->first()
            ?? MataPelajaran::where('nama', 'like', '%Ilmu Pengetahuan Alam%')->first();
        $mapelInf = MataPelajaran::where('kode', 'INF')->first()
            ?? MataPelajaran::where('nama', 'like', '%Informatika%')->first();

        if ($guruMultiMapel && $mapelFis && $mapelInf) {
            $kelasSample = Kelas::orderBy('tingkat')->orderBy('nama')->take(4)->get();
            foreach ($kelasSample->take(2) as $k) {
                GuruMapel::firstOrCreate([
                    'guru_id' => $guruMultiMapel->id,
                    'mata_pelajaran_id' => $mapelFis->id,
                    'kelas_id' => $k->id,
                ]);
            }
            foreach ($kelasSample->slice(2, 2) as $k) {
                GuruMapel::firstOrCreate([
                    'guru_id' => $guruMultiMapel->id,
                    'mata_pelajaran_id' => $mapelInf->id,
                    'kelas_id' => $k->id,
                ]);
            }
        }

        // 2. Bank soal & ujian bersama kategori ASAS Bahasa Indonesia dengan batas minimal submit menit ke-75
        $mapelBin = MataPelajaran::where('kode', 'BIN')->first()
            ?? MataPelajaran::where('nama', 'like', '%Bahasa Indonesia%')->first();

        $ujianAsas = null;
        if ($guruBin && $mapelBin) {
            $paketAsasBin = KategoriSoal::firstOrCreate(
                [
                    'guru_id' => $guruBin->id,
                    'mata_pelajaran_id' => $mapelBin->id,
                    'nama' => 'ASAS Bahasa Indonesia Bersama',
                ],
                [
                    'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
                    'deskripsi' => 'Bank soal bersama kategori ASAS untuk seluruh kelas.',
                ]
            );

            if ($paketAsasBin->soals()->count() === 0) {
                $soal1 = Soal::create([
                    'guru_id' => $guruBin->id,
                    'mata_pelajaran_id' => $mapelBin->id,
                    'kategori_soal_id' => $paketAsasBin->id,
                    'tipe' => 'pilihan_ganda',
                    'pertanyaan' => 'Struktur teks laporan hasil observasi yang berisi gambaran umum objek yang diamati disebut bagian...',
                    'poin' => 50,
                ]);
                SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'A', 'teks' => 'Pernyataan Umum / Klasifikasi', 'is_benar' => true, 'urutan' => 1]);
                SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'B', 'teks' => 'Deskripsi Manfaat', 'is_benar' => false, 'urutan' => 2]);
                SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'C', 'teks' => 'Koda / Penutup', 'is_benar' => false, 'urutan' => 3]);
                SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'D', 'teks' => 'Orientasi', 'is_benar' => false, 'urutan' => 4]);

                $soal2 = Soal::create([
                    'guru_id' => $guruBin->id,
                    'mata_pelajaran_id' => $mapelBin->id,
                    'kategori_soal_id' => $paketAsasBin->id,
                    'tipe' => 'benar_salah',
                    'pertanyaan' => 'Kalimat fakta dalam teks eksposisi harus didukung oleh data atau peristiwa yang benar-benar terjadi.',
                    'poin' => 50,
                ]);
                SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
                SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);
            }

            if ($admin) {
                $kelasTargets = Kelas::orderBy('tingkat')->orderBy('nama')->take(3)->pluck('id')->all();
                $ujianAsas = Ujian::firstOrCreate(
                    ['token' => 'ASAS99'],
                    [
                        'guru_id' => $admin->id,
                        'mata_pelajaran_id' => $mapelBin->id,
                        'judul' => 'ASAS Bahasa Indonesia Terpadu',
                        'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
                        'deskripsi' => 'Asesmen Sumatif Akhir Semester terpusat dengan batas submit minimal menit ke-75.',
                        'durasi_menit' => 90,
                        'min_submit_minutes' => 75,
                        'waktu_mulai' => now()->subDays(1),
                        'waktu_selesai' => now()->addDays(3),
                        'kkm' => 75,
                        'acak_soal' => true,
                        'acak_opsi' => true,
                        'tampilkan_nilai' => true,
                        'is_anti_cheat' => true,
                        'is_active' => true,
                    ]
                );

                if (! empty($kelasTargets)) {
                    $ujianAsas->kelas()->syncWithoutDetaching($kelasTargets);
                }

                $soalIds = $paketAsasBin->soals()->pluck('id')->all();
                $syncSoal = [];
                foreach ($soalIds as $idx => $sId) {
                    $syncSoal[$sId] = ['urutan' => $idx + 1];
                }
                if (! empty($syncSoal)) {
                    $ujianAsas->soals()->syncWithoutDetaching($syncSoal);
                }

                // Seed nilai awal ASAS: sebagian tuntas (>= 75), sebagian di bawah KKTP (< 75) untuk skenario remidi
                $sampleSiswas = User::where('role', 'siswa')
                    ->whereIn('kelas_id', $kelasTargets ?: [0])
                    ->orderBy('id')
                    ->take(5)
                    ->get();

                $sampleScores = [90, 80, 60, 50, 40];
                foreach ($sampleSiswas as $i => $s) {
                    $score = $sampleScores[$i] ?? 65;
                    ExamAttempt::firstOrCreate(
                        ['ujian_id' => $ujianAsas->id, 'user_id' => $s->id],
                        [
                            'token_used' => $ujianAsas->token,
                            'started_at' => now()->subHours(5),
                            'finished_at' => now()->subHours(4),
                            'status' => 'selesai',
                            'score_auto' => $score,
                            'score_essay' => 0,
                            'score_total' => $score,
                            'needs_grading' => false,
                            'ip_address' => '127.0.0.1',
                            'user_agent' => 'Mozilla/5.0',
                            'violation_count' => 0,
                        ]
                    );
                }

                // 3. Jadwal Remidi Aktif untuk ASAS Bahasa Indonesia (hanya siswa < 75 yang bisa melihat & mengerjakan)
                $asasRemidiUserIds = ExamAttempt::where('ujian_id', $ujianAsas->id)
                    ->where('score_total', '<', (float) $ujianAsas->kkm)
                    ->pluck('user_id')
                    ->unique()
                    ->values()
                    ->all();

                if (! empty($asasRemidiUserIds)) {
                    $remidiAsas = Ujian::firstOrCreate(
                        ['token' => 'REM002'],
                        [
                            'guru_id' => $admin->id,
                            'mata_pelajaran_id' => $ujianAsas->mata_pelajaran_id,
                            'parent_ujian_id' => $ujianAsas->id,
                            'is_remedial' => true,
                            'judul' => '[REMIDI] '.$ujianAsas->judul,
                            'kategori_evaluasi' => KategoriEvaluasi::Asas->value,
                            'deskripsi' => 'Remidi ASAS Bahasa Indonesia khusus siswa di bawah KKTP (75).',
                            'durasi_menit' => 60,
                            'min_submit_minutes' => 0,
                            'waktu_mulai' => now()->subMinutes(10),
                            'waktu_selesai' => now()->addDays(2),
                            'kkm' => 75,
                            'acak_soal' => true,
                            'acak_opsi' => true,
                            'tampilkan_nilai' => true,
                            'is_anti_cheat' => false,
                            'is_active' => true,
                        ]
                    );

                    $remidiAsas->kelas()->syncWithoutDetaching($kelasTargets);
                    $remidiAsas->targetSiswa()->syncWithoutDetaching($asasRemidiUserIds);
                    if (! empty($syncSoal)) {
                        $remidiAsas->soals()->syncWithoutDetaching($syncSoal);
                    }
                }
            }
        }

        // 4. Contoh Ujian Remidi yang sudah selesai dikerjakan & dinilai (membuktikan nilai asli tidak tertimpa)
        $ujianSumber = Ujian::where('is_remedial', false)
            ->when($ujianAsas, fn ($q) => $q->where('id', '!=', $ujianAsas->id))
            ->whereHas('attempts', fn ($q) => $q->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])->whereColumn('score_total', '<', 'ujian.kkm'))
            ->with(['kelas', 'soals'])
            ->first();

        if ($ujianSumber) {
            $remidiSiswaIds = ExamAttempt::where('ujian_id', $ujianSumber->id)
                ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
                ->where('score_total', '<', (float) $ujianSumber->kkm)
                ->pluck('user_id')
                ->unique()
                ->values()
                ->all();

            if (! empty($remidiSiswaIds)) {
                $ujianRemidi = Ujian::firstOrCreate(
                    ['token' => 'REM001'],
                    [
                        'guru_id' => $ujianSumber->guru_id,
                        'mata_pelajaran_id' => $ujianSumber->mata_pelajaran_id,
                        'parent_ujian_id' => $ujianSumber->id,
                        'is_remedial' => true,
                        'judul' => '[REMIDI] '.$ujianSumber->judul,
                        'kategori_evaluasi' => $ujianSumber->kategori_evaluasi ?: KategoriEvaluasi::LainLain->value,
                        'deskripsi' => 'Ujian remidi khusus siswa di bawah KKTP (nilai ujian asli tetap aman).',
                        'durasi_menit' => $ujianSumber->durasi_menit,
                        'min_submit_minutes' => 0,
                        'waktu_mulai' => now()->subHours(2),
                        'waktu_selesai' => now()->addDays(2),
                        'kkm' => $ujianSumber->kkm,
                        'acak_soal' => true,
                        'acak_opsi' => true,
                        'tampilkan_nilai' => true,
                        'is_anti_cheat' => false,
                        'is_active' => true,
                    ]
                );

                $ujianRemidi->kelas()->syncWithoutDetaching($ujianSumber->kelas->pluck('id')->all());
                $ujianRemidi->targetSiswa()->syncWithoutDetaching($remidiSiswaIds);

                $syncRemidiSoal = [];
                foreach ($ujianSumber->soals as $idx => $s) {
                    $syncRemidiSoal[$s->id] = ['urutan' => $idx + 1, 'poin_override' => $s->pivot->poin_override];
                }
                if (! empty($syncRemidiSoal)) {
                    $ujianRemidi->soals()->syncWithoutDetaching($syncRemidiSoal);
                }

                // Simulasikan 1 siswa remidi sudah mengerjakan & lulus (skor 80) sementara nilai aslinya tetap utuh
                $firstRemidiSiswaId = $remidiSiswaIds[0];
                $remidiAttempt = ExamAttempt::firstOrCreate(
                    ['ujian_id' => $ujianRemidi->id, 'user_id' => $firstRemidiSiswaId],
                    [
                        'token_used' => $ujianRemidi->token,
                        'started_at' => now()->subMinutes(50),
                        'finished_at' => now()->subMinutes(20),
                        'status' => 'selesai',
                        'score_auto' => 80,
                        'score_essay' => 0,
                        'score_total' => 80,
                        'needs_grading' => false,
                        'ip_address' => '127.0.0.1',
                        'user_agent' => 'Mozilla/5.0',
                        'violation_count' => 0,
                    ]
                );

                $firstSoal = $ujianSumber->soals->first();
                if ($firstSoal) {
                    ExamAnswer::firstOrCreate(
                        ['exam_attempt_id' => $remidiAttempt->id, 'soal_id' => $firstSoal->id],
                        [
                            'score_obtained' => 80,
                            'is_correct' => true,
                            'is_ragu' => false,
                            'is_graded' => true,
                        ]
                    );
                }
            }
        }
    }
}
