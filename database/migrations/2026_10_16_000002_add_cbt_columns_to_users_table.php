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
            $table->string('role', 20)->default('siswa')->index()->after('email');
            $table->string('nomor_induk', 50)->nullable()->unique()->after('role');
            $table->foreignId('kelas_id')->nullable()->after('nomor_induk')->constrained('kelas')->nullOnDelete();
            $table->string('telepon', 25)->nullable()->after('kelas_id');
            $table->string('foto')->nullable()->after('telepon');
            $table->boolean('is_active')->default(true)->after('foto');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['kelas_id']);
            $table->dropIndex(['role']);
            $table->dropUnique(['nomor_induk']);
            $table->dropColumn(['role', 'nomor_induk', 'kelas_id', 'telepon', 'foto', 'is_active']);
        });

        Schema::enableForeignKeyConstraints();
    }
};
