<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_soal', function (Blueprint $table): void {
            $table->string('kategori_evaluasi', 50)->default('LAIN-LAIN')->after('nama')->index();
        });

        Schema::table('ujian', function (Blueprint $table): void {
            $table->string('kategori_evaluasi', 50)->default('LAIN-LAIN')->after('judul')->index();
        });
    }

    public function down(): void
    {
        Schema::table('kategori_soal', function (Blueprint $table): void {
            $table->dropIndex(['kategori_evaluasi']);
            $table->dropColumn('kategori_evaluasi');
        });

        Schema::table('ujian', function (Blueprint $table): void {
            $table->dropIndex(['kategori_evaluasi']);
            $table->dropColumn('kategori_evaluasi');
        });
    }
};
