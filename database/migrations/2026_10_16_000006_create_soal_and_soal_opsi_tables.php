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
        Schema::create('soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->foreignId('kategori_soal_id')->nullable()->constrained('kategori_soal')->nullOnDelete();
            $table->enum('tipe', [
                'pilihan_ganda',
                'pilihan_ganda_kompleks',
                'benar_salah',
                'isian_singkat',
                'essay',
            ])->index();
            $table->longText('pertanyaan');
            $table->decimal('poin', 8, 2)->default(1.00);
            $table->text('kunci_jawaban_singkat')->nullable();
            $table->string('media_path')->nullable();
            $table->text('pembahasan')->nullable();
            $table->timestamps();

            $table->index(['guru_id', 'mata_pelajaran_id']);
        });

        Schema::create('soal_opsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->string('label', 10)->nullable(); // A, B, C, D, E, Benar, Salah
            $table->longText('teks');
            $table->string('media_path')->nullable();
            $table->boolean('is_benar')->default(false);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['soal_id', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('soal_opsi');
        Schema::dropIfExists('soal');
    }
};
