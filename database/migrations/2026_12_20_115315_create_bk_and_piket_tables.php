<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_bk_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->date('tanggal');
            $table->string('jenis_layanan', 40)->default('individu');
            $table->string('kategori', 40)->default('pribadi');
            $table->text('permasalahan');
            $table->text('tindak_lanjut')->nullable();
            $table->string('status', 20)->default('proses');
            $table->boolean('tampil_di_kesiswaan')->default(true);
            $table->timestamps();

            $table->index(['tanggal', 'kelas_id']);
            $table->index(['siswa_id', 'tanggal']);
        });

        Schema::create('jadwal_piket', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('hari'); // 1=Senin .. 5=Jumat
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hari', 'guru_id']);
        });

        Schema::create('absensi_piket_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->date('tanggal');
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['kelas_id', 'tanggal']);
            $table->index('tanggal');
        });

        Schema::create('absensi_piket_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_piket_harian_id')->constrained('absensi_piket_harian')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 1)->default('H'); // H, S, I, A
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['absensi_piket_harian_id', 'siswa_id'], 'abs_piket_detail_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_piket_detail');
        Schema::dropIfExists('absensi_piket_harian');
        Schema::dropIfExists('jadwal_piket');
        Schema::dropIfExists('catatan_bk');
    }
};
