<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table): void {
            $table->foreignId('parent_ujian_id')
                ->nullable()
                ->after('mata_pelajaran_id')
                ->constrained('ujian')
                ->nullOnDelete();
            $table->boolean('is_remedial')->default(false)->after('parent_ujian_id')->index();
        });

        Schema::create('ujian_siswa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ujian_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_siswa');

        Schema::table('ujian', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_ujian_id');
            $table->dropIndex(['is_remedial']);
            $table->dropColumn('is_remedial');
        });
    }
};
