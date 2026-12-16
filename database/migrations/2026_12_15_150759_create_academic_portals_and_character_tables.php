<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->foreignId('wali_kelas_id')
                ->nullable()
                ->after('deskripsi')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('parent_access_code', 20)
                ->nullable()
                ->after('telepon');
        });

        Schema::create('exam_character_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->unsignedTinyInteger('kejujuran')->default(100);
            $table->unsignedTinyInteger('kedisiplinan')->default(100);
            $table->unsignedTinyInteger('tanggung_jawab')->default(100);
            $table->unsignedTinyInteger('integritas')->default(100);
            $table->string('predikat', 30)->default('Sangat Baik');
            $table->text('catatan_deskripsi')->nullable();
            $table->text('catatan_manual')->nullable();
            $table->timestamps();
        });

        Schema::create('supervision_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengawas_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kepala_sekolah_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kategori', 50)->default('pembinaan');
            $table->string('judul', 180);
            $table->text('catatan_pengawas');
            $table->text('respon_kepala_sekolah')->nullable();
            $table->string('status', 30)->default('terkirim');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ijazah_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
            $table->string('tahun_pelajaran', 30)->default('2026/2027');
            $table->decimal('nr_sem_1', 6, 2)->nullable();
            $table->decimal('nr_sem_2', 6, 2)->nullable();
            $table->decimal('nr_sem_3', 6, 2)->nullable();
            $table->decimal('nr_sem_4', 6, 2)->nullable();
            $table->decimal('nr_sem_5', 6, 2)->nullable();
            $table->decimal('nr_sem_6', 6, 2)->nullable();
            $table->decimal('nr_rata', 6, 2)->nullable();
            $table->decimal('ut_score', 6, 2)->nullable();
            $table->string('ut_source', 20)->default('manual');
            $table->decimal('up_score', 6, 2)->nullable();
            $table->boolean('has_praktik')->default(false);
            $table->decimal('as_score', 6, 2)->nullable();
            $table->decimal('nilai_ijazah', 6, 2)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'mata_pelajaran_id', 'tahun_pelajaran'], 'ijazah_entries_unique_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ijazah_entries');
        Schema::dropIfExists('supervision_notes');
        Schema::dropIfExists('exam_character_reports');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('parent_access_code');
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wali_kelas_id');
        });
    }
};
