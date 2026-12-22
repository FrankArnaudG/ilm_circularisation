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
        // Deux lignes de balance sélectionnées peuvent désormais viser la
        // même entité pour un même fournisseur/période (doublon d'import) :
        // elles sont alors réparties sur deux demandes distinctes (deux
        // liens), jamais fusionnées ni additionnées (CampaignCreationService::
        // createForLines()). L'unicité (campagne, fournisseur, période) ne
        // doit donc plus être imposée en base — c'est le code applicatif qui
        // continue de ne créer qu'une seule demande par fournisseur/période
        // dans le cas courant (sans doublon).
        // Ordre important sous MySQL : l'index unique sert aussi d'index de
        // couverture pour la clé étrangère campaign_id, donc un index de
        // remplacement doit être créé avant de le supprimer (sinon "Cannot
        // drop index ... needed in a foreign key constraint").
        Schema::table('requests', function (Blueprint $table) {
            $table->index('campaign_id');
        });
        Schema::table('requests', function (Blueprint $table) {
            $table->dropUnique(['campaign_id', 'supplier_id', 'period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->unique(['campaign_id', 'supplier_id', 'period']);
        });
        Schema::table('requests', function (Blueprint $table) {
            $table->dropIndex(['campaign_id']);
        });
    }
};
