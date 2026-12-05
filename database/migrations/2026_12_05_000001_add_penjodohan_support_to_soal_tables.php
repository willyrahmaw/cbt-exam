<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            $table->string('tipe', 40)->change();
        });

        Schema::table('soal_opsi', function (Blueprint $table) {
            $table->longText('pair_teks')->nullable()->after('teks');
        });
    }

    public function down(): void
    {
        Schema::table('soal_opsi', function (Blueprint $table) {
            $table->dropColumn('pair_teks');
        });
    }
};
