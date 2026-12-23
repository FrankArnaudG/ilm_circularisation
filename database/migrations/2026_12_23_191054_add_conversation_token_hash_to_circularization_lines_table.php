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
        Schema::table('circularization_lines', function (Blueprint $table) {
            // Seul le hash SHA-256 du jeton est conservé (jamais le jeton en clair),
            // régénéré à chaque nouvel envoi de mail de conversation au fournisseur.
            $table->string('conversation_token_hash')->nullable()->unique()->after('qualification');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('circularization_lines', function (Blueprint $table) {
            $table->dropColumn('conversation_token_hash');
        });
    }
};
