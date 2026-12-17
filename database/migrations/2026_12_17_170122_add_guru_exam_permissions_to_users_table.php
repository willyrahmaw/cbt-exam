<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('can_access_all_mapel')->default(false)->after('is_active');
            $table->boolean('can_manage_central_exam')->default(false)->after('can_access_all_mapel');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['can_access_all_mapel', 'can_manage_central_exam']);
        });
    }
};
