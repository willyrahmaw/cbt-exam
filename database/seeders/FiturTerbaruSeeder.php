<?php

namespace Database\Seeders;

use App\Enums\KategoriEvaluasi;
use App\Models\ExamAttempt;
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

        // 2. Pastikan beberapa paket bank soal & ujian memiliki variasi KategoriEvaluasi
        $mapelBin = MataPelajaran::where('kode', 'BIN')->first()
            ?? MataPelajaran::where('nama', 'like', '%Bahasa Indonesia%')->first();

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

            // 3. Jadwal Ujian Bersama (ASAS) buatan Admin dengan batas minimal submit (menit ke-75 dari 90 menit)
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
                        'waktu_mulai' => now()->subHour(),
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
            }
        }

        // 4. Contoh Ujian Remidi otomatis untuk siswa di bawah KKTP pada ujian yang sudah ada
        $ujianSumber = Ujian::where('is_remedial', false)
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
                        'waktu_mulai' => now()->subMinutes(15),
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
            }
        }
    }
}
