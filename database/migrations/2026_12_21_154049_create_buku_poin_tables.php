<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_poin_siswa', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable()->unique();
            $table->enum('jenis', ['pelanggaran', 'reward'])->index();
            $table->string('kategori', 60)->default('Kedisiplinan')->index();
            $table->string('nama', 180);
            $table->unsignedInteger('poin');
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('catatan_poin_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('master_poin_id')->nullable()->constrained('master_poin_siswa')->nullOnDelete();
            $table->foreignId('pencatat_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('catatan_bk_id')->nullable()->constrained('catatan_bk')->nullOnDelete();
            $table->enum('jenis', ['pelanggaran', 'reward'])->index();
            $table->string('judul', 180);
            $table->unsignedInteger('poin');
            $table->date('tanggal')->index();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['aktif', 'diproses_bk', 'selesai'])->default('aktif')->index();
            $table->boolean('tampil_di_ortu')->default(true);
            $table->timestamps();

            $table->index(['siswa_id', 'jenis', 'tanggal']);
            $table->index(['kelas_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_poin_siswa');
        Schema::dropIfExists('master_poin_siswa');
    }
};
