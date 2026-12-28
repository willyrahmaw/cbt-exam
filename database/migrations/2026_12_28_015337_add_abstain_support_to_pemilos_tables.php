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
        if (! Schema::hasColumn('pemilos_events', 'allow_abstain')) {
            Schema::table('pemilos_events', function (Blueprint $table) {
                $table->boolean('allow_abstain')->default(false)->after('tampilkan_hasil_live');
            });
        }

        Schema::table('pemilos_votes', function (Blueprint $table) {
            $table->foreignId('kandidat_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pemilos_events', 'allow_abstain')) {
            Schema::table('pemilos_events', function (Blueprint $table) {
                $table->dropColumn('allow_abstain');
            });
        }
    }
};
