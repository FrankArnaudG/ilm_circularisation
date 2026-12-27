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
        // Backfill avant de resserrer la contrainte enum, sinon les lignes
        // 'preparer'/'reviewer' existantes violeraient le nouveau type.
        DB::table('users')->whereIn('role', ['preparer', 'reviewer'])->update(['role' => 'agent']);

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
