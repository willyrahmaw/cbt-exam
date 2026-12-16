<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruang_ujian', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->string('jenis', 20)->default('kelas'); // 'kelas' | 'lab'
            $table->unsignedInteger('kapasitas')->default(36);
            $table->string('lokasi', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ujian_ruang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('ruang_ujian_id')->constrained('ruang_ujian')->cascadeOnDelete();
            $table->foreignId('pengawas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sesi', 50)->default('Sesi 1');
            $table->timestamps();

            $table->unique(['ujian_id', 'ruang_ujian_id', 'sesi'], 'ujian_ruang_unique');
            $table->index(['pengawas_id', 'ujian_id']);
        });

        Schema::create('ujian_ruang_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_ruang_id')->constrained('ujian_ruang')->cascadeOnDelete();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ujian_id', 'siswa_id'], 'ujian_ruang_siswa_unique');
            $table->index(['ujian_ruang_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_ruang_siswa');
        Schema::dropIfExists('ujian_ruang');
        Schema::dropIfExists('ruang_ujian');
    }
};
