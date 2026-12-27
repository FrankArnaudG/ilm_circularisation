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
        // Élargir d'abord l'enum pour accepter 'agent' en plus des valeurs
        // existantes, sinon le backfill ci-dessous tronque (MySQL rejette
        // toute valeur hors de la liste enum courante).
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['preparer', 'reviewer', 'agent', 'admin'])->default('agent')->change();
        });

        DB::table('users')->whereIn('role', ['preparer', 'reviewer'])->update(['role' => 'agent']);

        // Puis resserrer à la liste finale, une fois qu'aucune ligne n'a plus
        // l'ancienne valeur.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['agent', 'admin'])->default('agent')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['preparer', 'reviewer', 'admin'])->default('preparer')->change();
        });

        // Les anciennes distinctions preparer/reviewer ne sont pas
        // récupérables après le backfill : tout retombe sur 'preparer'.
        DB::table('users')->where('role', 'agent')->update(['role' => 'preparer']);
    }
};
