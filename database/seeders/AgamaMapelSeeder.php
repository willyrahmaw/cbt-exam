<?php

namespace Database\Seeders;

use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianKelas;
use App\Models\UjianSoal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AgamaMapelSeeder extends Seeder
{
    /**
     * Seed 6 mata pelajaran agama resmi beserta guru pengampu, paket soal, butir soal,
     * jadwal ujian bertarget agama, dan siswa perwakilan ke-6 agama secara idempoten.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // Pastikan minimal ada 1 kelas sasaran bila database masih kosong
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        if ($kelasList->isEmpty()) {
            $kelasList = collect([
                Kelas::firstOrCreate(
                    ['nama' => 'X MIPA 1'],
                    ['tingkat' => '10', 'deskripsi' => 'Kelas X Peminatan MIPA 1']
                ),
            ]);
        }
        $primaryKelas = $kelasList->first();

        foreach ($this->agamaDefinitions() as $index => $def) {
            $agama = $def['agama'];

            // 1. Mata Pelajaran Agama
            $mapel = MataPelajaran::firstOrCreate(
                ['kode' => $def['kode']],
                [
                    'nama' => $def['nama'],
                    'agama' => $agama,
                    'deskripsi' => $def['deskripsi'],
                    'is_active' => true,
                ]
            );

            // 2. Akun Guru Pengampu Mapel Agama
            $guru = User::firstOrCreate(
                ['email' => $def['guru_email']],
                [
                    'name' => $def['guru_nama'],
                    'password' => $defaultPassword,
                    'role' => 'guru',
                    'nomor_induk' => $def['guru_nip'],
                    'telepon' => '08139000010'.($index + 1),
                    'is_active' => true,
                ]
            );

            // Penugasan umum (kelas_id = null => mencakup seluruh kelas pada mapel agama ini)
            GuruMapel::firstOrCreate([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kelas_id' => null,
            ]);

            // 3. Paket Soal (tanpa checklist agama karena agama sudah melekat pada MataPelajaran)
            $kategori = KategoriSoal::firstOrCreate(
                [
                    'guru_id' => $guru->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'nama' => "Bank Soal PAS {$def['kode']} ({$agama})",
                ],
                [
                    'deskripsi' => "Paket soal khusus peserta didik beragama {$agama}.",
                ]
            );

            // 4. Contoh Butir Soal Pilihan Ganda (2 butir per agama)
            $soalIds = [];
            foreach ($def['questions'] as $qIdx => $qData) {
                $soal = Soal::firstOrCreate(
                    [
                        'guru_id' => $guru->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'kategori_soal_id' => $kategori->id,
                        'pertanyaan' => $qData['pertanyaan'],
                    ],
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 50,
                        'pembahasan' => $qData['pembahasan'],
                    ]
                );

                if ($soal->wasRecentlyCreated || $soal->opsis()->count() === 0) {
                    $labels = ['A', 'B', 'C', 'D'];
                    foreach ($qData['opsi'] as $oIdx => $oText) {
                        SoalOpsi::create([
                            'soal_id' => $soal->id,
                            'label' => $labels[$oIdx] ?? chr(65 + $oIdx),
                            'teks' => $oText,
                            'is_benar' => $oIdx === $qData['kunci_index'],
                            'urutan' => $oIdx + 1,
                        ]);
                    }
                }

                $soalIds[$soal->id] = $qIdx + 1;
            }

            // 5. Jadwal Ujian Aktif Bertarget Agama
            $ujian = Ujian::firstOrCreate(
                [
                    'guru_id' => $guru->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'judul' => "Penilaian Akhir Semester — {$def['nama']}",
                ],
                [
                    'deskripsi' => "Ujian khusus siswa beragama {$agama}.",
                    'token' => $def['token'],
                    'durasi_menit' => 60,
                    'waktu_mulai' => now()->subHours(2),
                    'waktu_selesai' => now()->addDays(7),
                    'kkm' => 75,
                    'acak_soal' => false,
                    'acak_opsi' => true,
                    'tampilkan_nilai' => true,
                    'is_anti_cheat' => true,
                    'is_active' => true,
                    'is_mapel_agama' => true,
                    'target_agama' => $agama,
                ]
            );

            foreach ($kelasList as $kelas) {
                UjianKelas::firstOrCreate([
                    'ujian_id' => $ujian->id,
                    'kelas_id' => $kelas->id,
                ]);
            }

            foreach ($soalIds as $soalId => $urutan) {
                UjianSoal::firstOrCreate(
                    [
                        'ujian_id' => $ujian->id,
                        'soal_id' => $soalId,
                    ],
                    [
                        'urutan' => $urutan,
                    ]
                );
            }

            // 6. Akun Siswa Perwakilan Agama pada Kelas Pertama
            User::firstOrCreate(
                ['email' => $def['siswa_email']],
                [
                    'name' => $def['siswa_nama'],
                    'password' => $defaultPassword,
                    'role' => 'siswa',
                    'nomor_induk' => $def['siswa_nisn'],
                    'nomor_peserta' => 'AGM-00'.($index + 1),
                    'kelas_id' => $primaryKelas->id,
                    'agama' => $agama,
                    'telepon' => '08529000020'.($index + 1),
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Definisi 6 mata pelajaran agama resmi beserta soal otentik per agama.
     *
     * @return array<int, array<string, mixed>>
     */
    private function agamaDefinitions(): array
    {
        return [
            [
                'agama' => 'Islam',
                'kode' => 'PAI',
                'nama' => 'Pendidikan Agama Islam & Budi Pekerti',
                'deskripsi' => 'Al-Quran & Hadis, Aqidah, Akhlak, Fiqih Ibadah, dan Sejarah Kebudayaan Islam.',
                'guru_email' => 'guru.pai@cbt.com',
                'guru_nama' => 'Ustadz Ahmad Al-Faruq, S.Ag.',
                'guru_nip' => '198601012015011011',
                'token' => 'PAI001',
                'siswa_email' => 'siswa.islam@cbt.com',
                'siswa_nama' => 'Muhammad Rayyan Pratama',
                'siswa_nisn' => '0081000001',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Jumlah rukun Islam yang wajib dilaksanakan oleh setiap muslim adalah ...</p>',
                        'opsi' => ['3 perkara', '4 perkara', '5 perkara', '6 perkara'],
                        'kunci_index' => 2,
                        'pembahasan' => 'Rukun Islam terdiri atas 5 perkara: Syahadat, Shalat, Zakat, Puasa Ramadhan, dan Haji bagi yang mampu.',
                    ],
                    [
                        'pertanyaan' => '<p>Hukum bacaan apabila terdapat nun sukun atau tanwin bertemu dengan huruf <em>ba</em> (ب) disebut ...</p>',
                        'opsi' => ['Idzhar Halqi', 'Iqlab', 'Idgham Bighunnah', 'Ikhfa Haqiqi'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Iqlab adalah mengubah bunyi nun sukun/tanwin menjadi mim disertai dengung ketika bertemu huruf ba.',
                    ],
                ],
            ],
            [
                'agama' => 'Kristen',
                'kode' => 'PAK',
                'nama' => 'Pendidikan Agama Kristen & Budi Pekerti',
                'deskripsi' => 'Nilai-nilai Kristiani, Alkitab Perjanjian Lama & Baru, serta pelayanan kasih.',
                'guru_email' => 'guru.pak@cbt.com',
                'guru_nama' => 'Pdt. Daniel Kristianto, M.Th.',
                'guru_nip' => '198602022015011012',
                'token' => 'PAK002',
                'siswa_email' => 'siswa.kristen@cbt.com',
                'siswa_nama' => 'Jonathan Chrisnawan',
                'siswa_nisn' => '0081000002',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Dalam Galatia 5:22-23, yang merupakan bagian pertama dari buah-buah Roh adalah ...</p>',
                        'opsi' => ['Kasih', 'Penguasaan diri', 'Kesabaran', 'Kesetiaan'],
                        'kunci_index' => 0,
                        'pembahasan' => 'Buah Roh dalam Galatia 5:22 dimulai dengan kasih, sukacita, damai sejahtera, dan seterusnya.',
                    ],
                    [
                        'pertanyaan' => '<p>Hukum terutama yang diajarkan Yesus Kristus berpusat pada kasih kepada Tuhan dan ...</p>',
                        'opsi' => ['Harta benda', 'Sesama manusia seperti diri sendiri', 'Kekuasaan', 'Bangsa sendiri saja'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Matius 22:37-39 menegaskan kasihilah Tuhan Allahmu dan kasihilah sesamamu manusia seperti dirimu sendiri.',
                    ],
                ],
            ],
            [
                'agama' => 'Katolik',
                'kode' => 'PAKAT',
                'nama' => 'Pendidikan Agama Katolik & Budi Pekerti',
                'deskripsi' => 'Kitab Suci, Sakramen Gereja Katolik, Spiritualitas Kristiani, dan Ajaran Sosial Gereja.',
                'guru_email' => 'guru.pakat@cbt.com',
                'guru_nama' => 'Fransiskus Xaverius Budi, S.Pd.',
                'guru_nip' => '198603032015011013',
                'token' => 'PKT003',
                'siswa_email' => 'siswa.katolik@cbt.com',
                'siswa_nama' => 'Yohanes Baptista Nugroho',
                'siswa_nisn' => '0081000003',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Jumlah seluruh sakramen dalam tradisi Gereja Katolik adalah ...</p>',
                        'opsi' => ['5 sakramen', '6 sakramen', '7 sakramen', '8 sakramen'],
                        'kunci_index' => 2,
                        'pembahasan' => 'Gereja Katolik mengakui 7 sakramen: Baptis, Ekaristi, Krisma, Tobat, Pengurapan Orang Sakit, Imamat, dan Perkawinan.',
                    ],
                    [
                        'pertanyaan' => '<p>Sakramen yang menjadi pintu masuk pertama seseorang menjadi anggota Gereja Katolik adalah ...</p>',
                        'opsi' => ['Sakramen Krisma', 'Sakramen Pembaptisan', 'Sakramen Tobat', 'Sakramen Ekaristi'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Sakramen Baptis merupakan sakramen inisiasi pertama dalam Gereja Katolik.',
                    ],
                ],
            ],
            [
                'agama' => 'Hindu',
                'kode' => 'PAH',
                'nama' => 'Pendidikan Agama Hindu & Budi Pekerti',
                'deskripsi' => 'Weda, Panca Sradha, Tri Hita Karana, dan Etika Susila Hindu.',
                'guru_email' => 'guru.pah@cbt.com',
                'guru_nama' => 'I Wayan Dharma Putra, S.Ag.',
                'guru_nip' => '198604042015011014',
                'token' => 'PAH004',
                'siswa_email' => 'siswa.hindu@cbt.com',
                'siswa_nama' => 'I Made Arya Wijaya',
                'siswa_nisn' => '0081000004',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Lima dasar keyakinan umat Hindu dikenal dengan istilah ...</p>',
                        'opsi' => ['Tri Murti', 'Panca Sradha', 'Catur Purusa Artha', 'Tri Kaya Parisudha'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Panca Sradha terdiri atas Brahman, Atman, Karmaphala, Samsara (Punarbhawa), dan Moksa.',
                    ],
                    [
                        'pertanyaan' => '<p>Konsep keharmonisan hubungan manusia dengan Tuhan, sesama manusia, dan lingkungan alam disebut ...</p>',
                        'opsi' => ['Tri Hita Karana', 'Tat Twam Asi', 'Ahimsa', 'Catur Asrama'],
                        'kunci_index' => 0,
                        'pembahasan' => 'Tri Hita Karana adalah tiga penyebab kebahagiaan melalui keseimbangan Parahyangan, Pawongan, dan Palemahan.',
                    ],
                ],
            ],
            [
                'agama' => 'Buddha',
                'kode' => 'PAB',
                'nama' => 'Pendidikan Agama Buddha & Budi Pekerti',
                'deskripsi' => 'Tripitaka, Catur Arya Satyani, Jalan Mulia Berunsur Delapan, dan Sila.',
                'guru_email' => 'guru.pab@cbt.com',
                'guru_nama' => 'Ratna Metta Kusuma, S.Ag.',
                'guru_nip' => '198605052015012015',
                'token' => 'PAB005',
                'siswa_email' => 'siswa.buddha@cbt.com',
                'siswa_nama' => 'Siddharta Putra Wijaya',
                'siswa_nisn' => '0081000005',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Tiga permata tempat berlindung umat Buddha disebut ...</p>',
                        'opsi' => ['Tri Pitaka', 'Tri Ratna', 'Pancasila Buddhis', 'Brahmavihara'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Tri Ratna (Tiratana) terdiri atas Buddha, Dhamma, dan Sangha.',
                    ],
                    [
                        'pertanyaan' => '<p>Sila pertama dalam Pancasila Buddhis mengajarkan tekad untuk melatih diri menghindari ...</p>',
                        'opsi' => ['Pembunuhan makhluk hidup', 'Berbicara kasar', 'Bermalas-malasan', 'Makan berlebihan'],
                        'kunci_index' => 0,
                        'pembahasan' => 'Panatipata veramani sikkhapadam samadiyami berarti tekad melatih diri menghindari pembunuhan makhluk hidup.',
                    ],
                ],
            ],
            [
                'agama' => 'Konghucu',
                'kode' => 'PAKH',
                'nama' => 'Pendidikan Agama Konghucu & Budi Pekerti',
                'deskripsi' => 'Wu Jing, Si Shu, Delapan Kebajikan (Ba De), serta penghormatan leluhur dan Tiong Yong.',
                'guru_email' => 'guru.pakh@cbt.com',
                'guru_nama' => 'Ws. Hendra Gunawan, S.Ag.',
                'guru_nip' => '198606062015011016',
                'token' => 'PKH006',
                'siswa_email' => 'siswa.konghucu@cbt.com',
                'siswa_nama' => 'Kevin Dharmawan Tan',
                'siswa_nisn' => '0081000006',
                'questions' => [
                    [
                        'pertanyaan' => '<p>Kitab suci utama dalam ajaran Ru Jiao (Konghucu) terdiri atas Si Shu dan ...</p>',
                        'opsi' => ['Tripitaka', 'Wu Jing', 'Weda', 'Taurat'],
                        'kunci_index' => 1,
                        'pembahasan' => 'Kitab Suci Konghucu mencakup Si Shu (Kitab Yang Empat) dan Wu Jing (Kitab Yang Lima).',
                    ],
                    [
                        'pertanyaan' => '<p>Dalam lima kebajikan utama (Wu Chang), nilai "Ren" bermakna ...</p>',
                        'opsi' => ['Cinta kasih / Perikemanusiaan', 'Kesusilaan', 'Kebijaksanaan', 'Kesetiaan janji'],
                        'kunci_index' => 0,
                        'pembahasan' => 'Wu Chang terdiri dari Ren (cinta kasih), Yi (kebenaran/keadilan), Li (kesusilaan), Zhi (kebijaksanaan), dan Xin (dapat dipercaya).',
                    ],
                ],
            ],
        ];
    }
}
