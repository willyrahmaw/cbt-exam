<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hari_libur', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama', 150);
            $table->string('tipe', 30)->default('nasional'); // nasional | cuti_bersama | libur_sekolah
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tanggal', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
    }
};
