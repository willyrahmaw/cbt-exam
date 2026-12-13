<?php

use App\Models\MataPelajaran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->string('agama', 30)->nullable()->after('nama');
            $table->index('agama');
        });

        // Isi otomatis kolom agama untuk mapel agama yang sudah ada berdasarkan kode/nama
        $mapels = DB::table('mata_pelajaran')->get(['id', 'kode', 'nama']);
        foreach ($mapels as $m) {
            $agama = MataPelajaran::detectAgamaFromNameOrCode($m->kode, $m->nama);

            if ($agama !== null) {
                DB::table('mata_pelajaran')->where('id', $m->id)->update(['agama' => $agama]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->dropIndex(['agama']);
            $table->dropColumn('agama');
        });
    }
};
