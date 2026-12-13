<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gradebooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('semester', 30)->default('1(Ganjil)');
            $table->string('tahun_pelajaran', 30)->default('2026/2027');
            $table->string('kktp', 50)->default('(66 - 85) %');
            $table->string('target_agama', 30)->nullable();
            $table->string('kepala_sekolah')->nullable();
            $table->string('nama_guru')->nullable();
            $table->string('tempat_tanggal')->nullable();
            $table->json('sumatif_ujian_map')->nullable();
            $table->timestamps();

            $table->unique(
                ['guru_id', 'mata_pelajaran_id', 'kelas_id', 'semester', 'tahun_pelajaran'],
                'gradebooks_unique_scope'
            );
        });

        Schema::create('gradebook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gradebook_id')->constrained('gradebooks')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->json('sumatif_data')->nullable();
            $table->decimal('sas_nontes_prkt', 6, 2)->nullable();
            $table->decimal('sas_nontes_rp', 6, 2)->nullable();
            $table->decimal('sas_tes_ttls', 6, 2)->nullable();
            $table->decimal('sas_tes_rp', 6, 2)->nullable();
            $table->string('sas_tes_source', 20)->default('manual');
            $table->decimal('nr_as', 6, 2)->nullable();
            $table->decimal('na_sas', 6, 2)->nullable();
            $table->unsignedSmallInteger('nilai_rapor')->nullable();
            $table->timestamps();

            $table->unique(['gradebook_id', 'siswa_id'], 'gradebook_entries_unique_siswa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gradebook_entries');
        Schema::dropIfExists('gradebooks');
    }
};
