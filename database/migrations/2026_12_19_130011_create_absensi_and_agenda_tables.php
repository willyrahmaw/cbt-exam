<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_sesi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jam_ke', 30)->nullable();
            $table->unsignedInteger('pertemuan_ke')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamps();

            $table->index(['guru_id', 'kelas_id', 'mata_pelajaran_id', 'tanggal'], 'absensi_sesi_lookup_idx');
        });

        Schema::create('absensi_detail', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('absensi_sesi_id')->constrained('absensi_sesi')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->char('status', 1)->default('H'); // H = Hadir, S = Sakit, I = Izin, A = Alpa
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['absensi_sesi_id', 'siswa_id']);
        });

        Schema::create('agenda_harian', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->foreignId('absensi_sesi_id')->nullable()->constrained('absensi_sesi')->nullOnDelete();
            $table->date('tanggal');
            $table->string('jam_ke_waktu', 60)->nullable();
            $table->text('materi_dan_kegiatan_mengajar');
            $table->text('kegiatan_belajar')->nullable();
            $table->text('alat_dan_sumber_belajar')->nullable();
            $table->text('evaluasi')->nullable();
            $table->timestamps();

            $table->index(['guru_id', 'tanggal'], 'agenda_harian_guru_tgl_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_harian');
        Schema::dropIfExists('absensi_detail');
        Schema::dropIfExists('absensi_sesi');
    }
};
