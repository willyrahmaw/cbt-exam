<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_poin_siswa', function (Blueprint $table) {
            $table->string('keyakinan_kelas', 255)->nullable()->after('keterangan');
            $table->text('alasan_validasi')->nullable()->after('keyakinan_kelas');
            $table->text('solusi_komitmen')->nullable()->after('alasan_validasi');
            $table->text('langkah_pencegahan')->nullable()->after('solusi_komitmen');
            $table->enum('status_restitusi', ['selesai', 'dalam_pemantauan', 'perlu_tindak_lanjut'])
                ->default('dalam_pemantauan')
                ->after('langkah_pencegahan')
                ->index();
        });

        Schema::create('kolaborasi_ortu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('catatan_poin_id')->nullable()->constrained('catatan_poin_siswa')->nullOnDelete();
            $table->foreignId('pencatat_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->enum('bentuk_komunikasi', ['telepon', 'wa', 'tatap_muka'])->default('wa');
            $table->text('poin_diskusi');
            $table->text('kesepakatan')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kolaborasi_ortu');

        Schema::table('catatan_poin_siswa', function (Blueprint $table) {
            $table->dropColumn([
                'keyakinan_kelas',
                'alasan_validasi',
                'solusi_komitmen',
                'langkah_pencegahan',
                'status_restitusi',
            ]);
        });
    }
};
