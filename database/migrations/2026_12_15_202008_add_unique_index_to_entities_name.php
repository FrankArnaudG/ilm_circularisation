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
        // sinon l'ajout de l'index échoue sur les données déjà en base.
        $duplicateNames = DB::table('entities')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('count(*) > 1')
            ->pluck('name');

        foreach ($duplicateNames as $name) {
            $duplicates = DB::table('entities')->where('name', $name)->orderBy('id')->get();

            foreach ($duplicates->skip(1) as $index => $duplicate) {
                DB::table('entities')->where('id', $duplicate->id)->update([
                    'name' => $duplicate->name.' ('.($index + 2).')',
                ]);
            }
        }

        Schema::table('entities', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entities', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
