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
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_used', 10)->index();
            $table->enum('status', [
                'berlangsung',
                'selesai',
                'dilanggar',
                'waktu_habis',
            ])->default('berlangsung')->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device_id', 100)->nullable();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->decimal('score_auto', 8, 2)->default(0.00);
            $table->decimal('score_essay', 8, 2)->default(0.00);
            $table->decimal('score_total', 8, 2)->default(0.00);
            $table->boolean('needs_grading')->default(false)->index();
            $table->integer('violation_count')->default(0);
            $table->timestamps();

            $table->index(['ujian_id', 'user_id', 'status']);
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->json('selected_opsi_ids')->nullable();
            $table->longText('jawaban_teks')->nullable();
            $table->boolean('is_ragu')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->decimal('score_obtained', 8, 2)->default(0.00);
            $table->text('catatan_guru')->nullable();
            $table->boolean('is_graded')->default(false);
            $table->dateTime('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'soal_id']);
        });

        Schema::create('exam_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->string('event_type', 50)->index();
            $table->text('description')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['exam_attempt_id', 'event_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_activity_logs');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempts');
    }
};
