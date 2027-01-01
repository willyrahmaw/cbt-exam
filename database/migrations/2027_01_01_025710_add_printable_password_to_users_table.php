<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'printable_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('printable_password')->nullable()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'printable_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('printable_password');
            });
        }
    }
};
