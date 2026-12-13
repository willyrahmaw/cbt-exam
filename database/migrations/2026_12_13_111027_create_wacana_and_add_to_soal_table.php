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
        Schema::create('wacana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->foreignId('kategori_soal_id')->nullable()->constrained('kategori_soal')->nullOnDelete();
            $table->string('judul');
            $table->longText('konten');
            $table->string('media_path')->nullable();
            $table->timestamps();

            $table->index(['guru_id', 'mata_pelajaran_id']);
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->foreignId('wacana_id')->nullable()->after('kategori_soal_id')->constrained('wacana')->nullOnDelete();
            $table->integer('wacana_urutan')->nullable()->after('wacana_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wacana_id');
            $table->dropColumn('wacana_urutan');
        });

        Schema::dropIfExists('wacana');
    }
};
