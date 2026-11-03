<?php

namespace App\Imports;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToCollection, WithHeadingRow
{
    public array $errors = [];

    public int $importedCount = 0;

    public function collection(Collection $rows): void
    {
        $rowIndex = 2; // Baris 1 adalah header

        foreach ($rows as $row) {
            $defaultPassword = (strtolower(trim($row['role'] ?? 'siswa')) === 'siswa' && ! empty(trim($row['nomor_induk'] ?? $row['nip'] ?? $row['nisn'] ?? '')))
                ? trim($row['nomor_induk'] ?? $row['nip'] ?? $row['nisn'] ?? '')
                : 'password123';

            $data = [
                'nama' => trim($row['nama'] ?? $row['name'] ?? ''),
                'email' => trim($row['email'] ?? ''),
                'role' => strtolower(trim($row['role'] ?? 'siswa')),
                'nomor_induk' => trim($row['nomor_induk'] ?? $row['nip'] ?? $row['nisn'] ?? ''),
                'kelas' => trim($row['kelas'] ?? ''),
                'telepon' => trim($row['telepon'] ?? $row['phone'] ?? ''),
                'password' => ! empty(trim($row['password'] ?? '')) ? trim($row['password']) : $defaultPassword,
            ];

            // Abaikan baris kosong
            if (empty($data['nama']) && empty($data['email'])) {
                $rowIndex++;

                continue;
            }

            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'role' => ['required', 'in:admin,guru,siswa'],
                'nomor_induk' => ['nullable', 'string', 'max:50', 'unique:users,nomor_induk'],
                'telepon' => ['nullable', 'string', 'max:25'],
                'password' => ['nullable', 'string', 'min:6'],
            ], [
                'nama.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah terdaftar.',
                'role.in' => 'Role harus admin, guru, atau siswa.',
                'nomor_induk.unique' => 'Nomor Induk sudah terdaftar.',
                'password.min' => 'Kata sandi minimal 6 karakter.',
            ]);

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $rowIndex,
                    'name' => $data['nama'] ?: '(Tanpa Nama)',
                    'errors' => $validator->errors()->all(),
                ];
                $rowIndex++;

                continue;
            }

            // Cari kelas jika ada dan role = siswa
            $kelasId = null;
            if ($data['role'] === 'siswa' && ! empty($data['kelas'])) {
                $kelas = Kelas::where('nama', $data['kelas'])->first();
                if ($kelas) {
                    $kelasId = $kelas->id;
                }
            }

            User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'role' => $data['role'],
                'nomor_induk' => $data['nomor_induk'] ?: null,
                'kelas_id' => $kelasId,
                'telepon' => $data['telepon'] ?: null,
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $this->importedCount++;
            $rowIndex++;
        }
    }
}
