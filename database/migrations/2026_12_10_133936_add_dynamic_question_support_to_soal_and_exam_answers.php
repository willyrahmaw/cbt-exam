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
        Schema::table('soal', function (Blueprint $table) {
            $table->boolean('is_dynamic')->default(false)->after('tipe')->index();
            $table->json('param_config')->nullable()->after('is_dynamic');
        });

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->json('rendered_params')->nullable()->after('jawaban_teks');
            $table->text('expected_answer')->nullable()->after('rendered_params');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropColumn(['rendered_params', 'expected_answer']);
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->dropColumn(['is_dynamic', 'param_config']);
        });
    }
};
