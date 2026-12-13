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
        Schema::table('users', function (Blueprint $table) {
            $table->string('agama', 30)->nullable()->after('kelas_id')->index();
        });

        Schema::table('kategori_soal', function (Blueprint $table) {
            $table->boolean('is_mapel_agama')->default(false)->after('deskripsi');
            $table->string('agama', 30)->nullable()->after('is_mapel_agama')->index();
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->boolean('is_mapel_agama')->default(false)->after('tipe');
            $table->string('agama', 30)->nullable()->after('is_mapel_agama')->index();
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->boolean('is_mapel_agama')->default(false)->after('is_active');
            $table->string('target_agama', 30)->nullable()->after('is_mapel_agama')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropIndex(['target_agama']);
            $table->dropColumn(['is_mapel_agama', 'target_agama']);
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->dropIndex(['agama']);
            $table->dropColumn(['is_mapel_agama', 'agama']);
        });

        Schema::table('kategori_soal', function (Blueprint $table) {
            $table->dropIndex(['agama']);
            $table->dropColumn(['is_mapel_agama', 'agama']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['agama']);
            $table->dropColumn('agama');
        });
    }
};
