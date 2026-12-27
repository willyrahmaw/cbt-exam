<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skl_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('tahun_pelajaran', 20);
            $table->string('nomor_surat', 150)->nullable()->index();
            $table->boolean('is_auto_number')->default(false);
            $table->string('tempat_surat', 120)->nullable();
            $table->string('tanggal_lulus', 80)->nullable();
            $table->decimal('rata_rata', 6, 2)->nullable();
            $table->json('subjects_snapshot')->nullable();
            $table->foreignId('dicetak_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('printed_at')->useCurrent();
            $table->timestamps();

            $table->index(['kelas_id', 'tahun_pelajaran']);
            $table->index(['siswa_id', 'tahun_pelajaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skl_archives');
    }
};
