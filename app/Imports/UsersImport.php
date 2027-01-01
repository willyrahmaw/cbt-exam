<?php

namespace App\Imports;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToCollection, WithHeadingRow
{
    public array $errors = [];

    public int $importedCount = 0;

    public function collection(Collection $rows): void
    {
        $rowIndex = 2; // Baris 1 adalah header

        foreach ($rows as $rawRow) {
            // Normalisasi key array ke format lowercase tanpa spasi
            $row = [];
            foreach ($rawRow as $key => $val) {
                $cleanKey = strtolower(str_replace([' ', '-'], '_', trim((string) $key)));
                $row[$cleanKey] = is_string($val) ? trim($val) : $val;
            }

            $nama = trim((string) ($row['nama'] ?? $row['name'] ?? $row['nama_lengkap'] ?? $row['nama_siswa'] ?? ''));

            // Tangani nomor induk / NISN (baik string maupun number dari Excel)
            $nomorInduk = trim((string) ($row['nomor_induk'] ?? $row['nisn'] ?? $row['nis'] ?? $row['nip'] ?? $row['no_induk'] ?? ''));
            if (is_numeric($nomorInduk) && (str_contains($nomorInduk, '.') || stripos($nomorInduk, 'e') !== false)) {
                $nomorInduk = sprintf('%.0f', (float) $nomorInduk);
            }

            // Nomor Peserta Fleksibel (huruf, angka, strip, misal: SAT967-001)
            $nomorPeserta = trim((string) ($row['nomor_peserta'] ?? $row['no_peserta'] ?? $row['nomor_peserta_ujian'] ?? $row['no_ujian'] ?? ''));

            $email = trim((string) ($row['email'] ?? $row['surel'] ?? ''));

            $rawRole = trim((string) ($row['role'] ?? $row['peran'] ?? ''));
            $role = ! empty($rawRole) ? strtolower($rawRole) : 'siswa';

            $kelas = trim((string) ($row['kelas'] ?? $row['class'] ?? $row['rombel'] ?? ''));

            $rawAgama = trim((string) ($row['agama'] ?? $row['religion'] ?? $row['kepercayaan'] ?? ''));
            $normalizedAgama = User::normalizeAgama($rawAgama);
            $agamaInvalid = ($rawAgama !== '' && $normalizedAgama === null);

            $rawJenisKelamin = trim((string) ($row['jenis_kelamin'] ?? $row['jk'] ?? $row['kelamin'] ?? $row['gender'] ?? $row['sex'] ?? $row['l_p'] ?? $row['lp'] ?? ''));
            $normalizedJenisKelamin = User::normalizeJenisKelamin($rawJenisKelamin);
            $jenisKelaminInvalid = ($rawJenisKelamin !== '' && $normalizedJenisKelamin === null);

            $telepon = trim((string) ($row['telepon'] ?? $row['phone'] ?? $row['no_hp'] ?? $row['hp'] ?? ''));
            if (is_numeric($telepon) && (str_contains($telepon, '.') || stripos($telepon, 'e') !== false)) {
                $telepon = sprintf('%.0f', (float) $telepon);
            }

            $password = trim((string) ($row['password'] ?? $row['kata_sandi'] ?? $row['sandi'] ?? ''));

            // Abaikan baris kosong
            if (empty($nama) && empty($email) && empty($nomorInduk)) {
                $rowIndex++;

                continue;
            }

            // Jika email kosong, generate email otomatis dari nomor induk atau nama
            if (empty($email)) {
                if (! empty($nomorInduk)) {
                    $cleanNi = preg_replace('/[^a-zA-Z0-9]/', '', $nomorInduk);
                    $email = strtolower($cleanNi).'@siswa.cbt';
                } elseif (! empty($nama)) {
                    $slug = Str::slug($nama, '');
                    $email = $slug.$rowIndex.'@siswa.cbt';
                }
            }

            // Password default
            if (empty($password)) {
                $password = ($role === 'siswa' && ! empty($nomorInduk)) ? $nomorInduk : 'password123';
            }

            $data = [
                'nama' => $nama,
                'email' => $email,
                'role' => $role,
                'nomor_induk' => $nomorInduk ?: null,
                'nomor_peserta' => $nomorPeserta ?: null,
                'kelas' => $kelas,
                'agama' => $normalizedAgama,
                'jenis_kelamin' => $normalizedJenisKelamin,
                'telepon' => $telepon ?: null,
                'password' => $password,
            ];

            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'role' => ['required', 'in:admin,guru,pengawas,siswa'],
                'nomor_induk' => ['nullable', 'string', 'max:50', 'unique:users,nomor_induk'],
                'nomor_peserta' => ['nullable', 'string', 'max:50', 'unique:users,nomor_peserta'],
                'agama' => ['nullable', 'in:'.implode(',', User::AGAMA_OPTIONS)],
                'jenis_kelamin' => ['nullable', 'in:L,P'],
                'telepon' => ['nullable', 'string', 'max:25'],
                'password' => ['nullable', 'string', 'min:4'],
            ], [
                'nama.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email :input sudah terdaftar.',
                'role.in' => 'Role harus admin, guru, pengawas, atau siswa.',
                'nomor_induk.unique' => 'Nomor Induk :input sudah terdaftar.',
                'nomor_peserta.unique' => 'Nomor Peserta :input sudah terdaftar.',
                'password.min' => 'Kata sandi minimal 4 karakter.',
            ]);

            if ($validator->fails() || $agamaInvalid || $jenisKelaminInvalid) {
                $rowErrors = $validator->errors()->all();
                if ($agamaInvalid) {
                    $rowErrors[] = "Agama '{$rawAgama}' tidak dikenali. Pilihan valid: ".implode(', ', User::AGAMA_OPTIONS).'.';
                }
                if ($jenisKelaminInvalid) {
                    $rowErrors[] = "Jenis kelamin '{$rawJenisKelamin}' tidak dikenali. Isi L (Laki-laki) atau P (Perempuan).";
                }
                $this->errors[] = [
                    'row' => $rowIndex,
                    'name' => $data['nama'] ?: '(Tanpa Nama)',
                    'errors' => $rowErrors,
                ];
                $rowIndex++;

                continue;
            }

            // Cari atau buat kelas jika role = siswa dan nama kelas diisi
            $kelasId = null;
            if ($data['role'] === 'siswa' && ! empty($data['kelas'])) {
                $namaKelas = trim($data['kelas']);
                $kelasModel = Kelas::whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($namaKelas)])->first();
                if (! $kelasModel) {
                    $kelasModel = Kelas::create(['nama' => $namaKelas]);
                }
                $kelasId = $kelasModel->id;
            }

            User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'role' => $data['role'],
                'nomor_induk' => $data['nomor_induk'],
                'nomor_peserta' => $data['nomor_peserta'],
                'kelas_id' => $kelasId,
                'agama' => $data['agama'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'telepon' => $data['telepon'],
                'password' => Hash::make($data['password']),
                'printable_password' => $data['role'] === 'siswa' ? $data['password'] : null,
                'is_active' => true,
            ]);

            $this->importedCount++;
            $rowIndex++;
        }
    }
}
