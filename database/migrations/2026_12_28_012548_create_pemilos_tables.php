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
        if (! Schema::hasColumn('users', 'is_panitia_pemilos')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_panitia_pemilos')->default(false)->after('is_anggota_kesiswaan');
            });
        }

        Schema::create('pemilos_events', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('tahun_pelajaran', 20)->default('2026/2027');
            $table->text('deskripsi')->nullable();
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('status', 20)->default('draft'); // draft | aktif | selesai
            $table->string('target_pemilih', 20)->default('siswa'); // siswa | semua
            $table->string('login_mode', 20)->default('token'); // token | sso | both
            $table->boolean('tampilkan_hasil_live')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pemilos_kandidat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('pemilos_events')->cascadeOnDelete();
            $table->unsignedInteger('no_urut');
            $table->string('nama_ketua');
            $table->string('kelas_ketua', 50)->nullable();
            $table->string('nama_wakil')->nullable();
            $table->string('kelas_wakil', 50)->nullable();
            $table->string('foto_path')->nullable();
            $table->string('tagline', 180)->nullable();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'no_urut']);
        });

        Schema::create('pemilos_dpt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('pemilos_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 12)->nullable();
            $table->boolean('is_eligible')->default(true);
            $table->boolean('is_voted')->default(false);
            $table->timestamp('voted_at')->nullable();
            $table->timestamp('token_used_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->unique(['event_id', 'token']);
            $table->index(['event_id', 'is_voted']);
        });

        Schema::create('pemilos_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('pemilos_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('login_via', 20)->default('token'); // token | sso
            $table->timestamp('voted_at')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });

        // Kotak suara rahasia (LUBERJURDIL): sengaja tanpa kolom user_id
        Schema::create('pemilos_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('pemilos_events')->cascadeOnDelete();
            $table->foreignId('kandidat_id')->constrained('pemilos_kandidat')->cascadeOnDelete();
            $table->timestamp('voted_at')->useCurrent();

            $table->index(['event_id', 'kandidat_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemilos_votes');
        Schema::dropIfExists('pemilos_voters');
        Schema::dropIfExists('pemilos_dpt');
        Schema::dropIfExists('pemilos_kandidat');
        Schema::dropIfExists('pemilos_events');

        if (Schema::hasColumn('users', 'is_panitia_pemilos')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_panitia_pemilos');
            });
        }
    }
};
