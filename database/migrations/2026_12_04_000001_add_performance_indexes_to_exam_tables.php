<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->index(['is_active', 'waktu_mulai', 'waktu_selesai'], 'ujian_active_window_idx');
            $table->index(['mata_pelajaran_id', 'waktu_mulai'], 'ujian_mapel_start_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['ujian_id', 'updated_at'], 'attempts_ujian_updated_idx');
            $table->index(['user_id', 'status'], 'attempts_user_status_idx');
        });

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->index(['exam_attempt_id', 'is_ragu'], 'answers_attempt_ragu_idx');
        });

        Schema::table('exam_activity_logs', function (Blueprint $table) {
            $table->index(['event_type', 'created_at'], 'activity_logs_event_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropIndex('ujian_active_window_idx');
            $table->dropIndex('ujian_mapel_start_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('attempts_ujian_updated_idx');
            $table->dropIndex('attempts_user_status_idx');
        });

        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropIndex('answers_attempt_ragu_idx');
        });

        Schema::table('exam_activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_event_created_idx');
        });
    }
};
