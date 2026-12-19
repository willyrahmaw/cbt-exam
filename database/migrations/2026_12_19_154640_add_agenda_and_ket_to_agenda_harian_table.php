<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_harian', function (Blueprint $table): void {
            $table->text('agenda')->nullable()->after('absensi_sesi_id');
            $table->text('ket')->nullable()->after('evaluasi');
        });
    }

    public function down(): void
    {
        Schema::table('agenda_harian', function (Blueprint $table): void {
            $table->dropColumn(['agenda', 'ket']);
        });
    }
};
