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
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_kepala_sekolah')->default(false)->after('is_anggota_kesiswaan');
            $table->boolean('is_waka_akademik')->default(false)->after('is_kepala_sekolah');
            $table->boolean('is_waka_kesiswaan')->default(false)->after('is_waka_akademik');
            $table->boolean('is_waka_sarpras')->default(false)->after('is_waka_kesiswaan');
            $table->boolean('is_waka_humas')->default(false)->after('is_waka_sarpras');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'is_kepala_sekolah',
                'is_waka_akademik',
                'is_waka_kesiswaan',
                'is_waka_sarpras',
                'is_waka_humas',
            ]);
        });
    }
};
