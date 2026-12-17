<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table): void {
            $table->unsignedSmallInteger('min_submit_minutes')->default(0)->after('durasi_menit');
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table): void {
            $table->dropColumn('min_submit_minutes');
        });
    }
};
