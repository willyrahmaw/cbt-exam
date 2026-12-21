<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catatan_poin_siswa', function (Blueprint $table) {
            $table->string('kategori_masalah', 60)->default('Kedisiplinan')->after('jenis')->index();
            $table->enum('tingkat_kasus', ['ringan', 'sedang', 'berat'])->default('ringan')->after('kategori_masalah')->index();
            $table->text('evaluasi_pimpinan')->nullable()->after('status_restitusi');
            $table->foreignId('evaluasi_by')->nullable()->after('evaluasi_pimpinan')->constrained('users')->nullOnDelete();
            $table->timestamp('evaluasi_at')->nullable()->after('evaluasi_by');
        });
    }

    public function down(): void
    {
        Schema::table('catatan_poin_siswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evaluasi_by');
            $table->dropColumn([
                'kategori_masalah',
                'tingkat_kasus',
                'evaluasi_pimpinan',
                'evaluasi_at',
            ]);
        });
    }
};
