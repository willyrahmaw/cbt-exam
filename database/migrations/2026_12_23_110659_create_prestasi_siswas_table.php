<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestasi_siswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('pencatat_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tahun_pelajaran', 20)->index();
            $table->string('semester', 15)->default('Ganjil');
            $table->string('kategori_lomba', 30)->index(); // OSN, O2SN, FLSN, FL2SN, Luar Dinas
            $table->string('penyelenggara_tipe', 30)->default('dinas_pendidikan'); // dinas_pendidikan | luar_dinas
            $table->string('nama_penyelenggara', 200);
            $table->string('nama_lomba', 200);
            $table->string('tingkat', 40)->index(); // Sekolah, Kecamatan, Kabupaten, Provinsi, Nasional, Internasional
            $table->string('peringkat', 100);
            $table->date('tanggal_lomba')->index();
            $table->string('foto_path')->nullable();
            $table->string('bukti_path')->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('tampil_di_ortu')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestasi_siswas');
    }
};
