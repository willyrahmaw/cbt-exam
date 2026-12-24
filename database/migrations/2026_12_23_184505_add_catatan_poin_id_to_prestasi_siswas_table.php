<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestasi_siswas', function (Blueprint $table) {
            $table->foreignId('catatan_poin_id')
                ->nullable()
                ->after('pencatat_id')
                ->constrained('catatan_poin_siswa')
                ->nullOnDelete();
            $table->unsignedSmallInteger('poin_apresiasi')
                ->default(0)
                ->after('peringkat');
        });
    }

    public function down(): void
    {
        Schema::table('prestasi_siswas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catatan_poin_id');
            $table->dropColumn('poin_apresiasi');
        });
    }
};
