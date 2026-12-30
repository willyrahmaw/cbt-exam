<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('exam_attempts', 'extra_minutes')) {
            Schema::table('exam_attempts', function (Blueprint $table) {
                $table->unsignedInteger('extra_minutes')->default(0)->after('violation_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_attempts', 'extra_minutes')) {
            Schema::table('exam_attempts', function (Blueprint $table) {
                $table->dropColumn('extra_minutes');
            });
        }
    }
};
