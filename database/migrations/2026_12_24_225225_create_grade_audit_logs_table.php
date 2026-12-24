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
        Schema::create('grade_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gradebook_id')->constrained('gradebooks')->cascadeOnDelete();
            $table->foreignId('gradebook_entry_id')->nullable()->constrained('gradebook_entries')->nullOnDelete();
            $table->foreignId('siswa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 32)->default('update');
            $table->string('field', 64)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['gradebook_id', 'created_at']);
            $table->index(['siswa_id', 'created_at']);
            $table->index('action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_audit_logs');
    }
};
