<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_harian', function (Blueprint $table): void {
            if (! Schema::hasColumn('agenda_harian', 'agenda')) {
                $table->text('agenda')->nullable()->after('absensi_sesi_id');
            }
            if (! Schema::hasColumn('agenda_harian', 'ket')) {
                $table->text('ket')->nullable()->after('evaluasi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('agenda_harian', function (Blueprint $table): void {
            foreach (['agenda', 'ket'] as $col) {
                if (Schema::hasColumn('agenda_harian', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
