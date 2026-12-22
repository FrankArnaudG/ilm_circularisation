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
        Schema::create('default_cc_emails', function (Blueprint $table) {
            $table->id();
            // Équipe interne (collègues) mise en copie par défaut sur tous les
            // envois de circularisation (pas des contacts fournisseur) :
            // configurée une fois pour toutes dans le Référentiel, reprise à
            // chaque envoi/relance, et reste modifiable ponctuellement.
            $table->string('email')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('default_cc_emails');
    }
};
