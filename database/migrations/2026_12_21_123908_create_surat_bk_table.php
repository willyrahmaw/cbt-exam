<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_bk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catatan_bk_id')->constrained('catatan_bk')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('guru_bk_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis_surat', 40)->default('panggilan_ortu');
            $table->string('nomor_surat', 120)->nullable();
            $table->string('tempat_surat', 100)->nullable();
            $table->date('tanggal_surat');
            $table->string('level_sp', 20)->nullable();
            $table->string('hari_tanggal_temu', 120)->nullable();
            $table->string('waktu_temu', 60)->nullable();
            $table->string('tempat_temu', 150)->nullable();
            $table->string('menghadap', 150)->nullable();
            $table->text('isi_alasan')->nullable();
            $table->timestamps();

            $table->index(['catatan_bk_id', 'jenis_surat']);
            $table->index(['siswa_id', 'tanggal_surat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_bk');
    }
};
