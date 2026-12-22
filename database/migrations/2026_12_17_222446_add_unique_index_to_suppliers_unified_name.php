<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Renomme les doublons existants avant de poser la contrainte unique,
        // sinon l'ajout de l'index échoue sur les données déjà en base
        // (même principe que add_unique_index_to_entities_name).
        $duplicateNames = DB::table('suppliers')
            ->select('unified_name')
            ->groupBy('unified_name')
            ->havingRaw('count(*) > 1')
            ->pluck('unified_name');

        foreach ($duplicateNames as $name) {
            $duplicates = DB::table('suppliers')->where('unified_name', $name)->orderBy('id')->get();

            foreach ($duplicates->skip(1) as $index => $duplicate) {
                DB::table('suppliers')->where('id', $duplicate->id)->update([
                    'unified_name' => $duplicate->unified_name.' ('.($index + 2).')',
                ]);
            }
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unique('unified_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique(['unified_name']);
        });
    }
};
