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
        // Une campagne peut désormais mélanger plusieurs périodes : un même
        // fournisseur peut y avoir deux demandes (une par période). L'unicité
        // doit donc porter sur (campagne, fournisseur, période), pas sur
        // (campagne, fournisseur) seul.
        // Ordre important sous MySQL : l'ancien index unique sert aussi
        // d'index de couverture pour la clé étrangère campaign_id, donc il
        // doit être remplacé par le nouveau avant d'être supprimé (sinon
        // "Cannot drop index ... needed in a foreign key constraint").
        Schema::table('requests', function (Blueprint $table) {
            $table->unique(['campaign_id', 'supplier_id', 'period']);
        });
        Schema::table('requests', function (Blueprint $table) {
            $table->dropUnique(['campaign_id', 'supplier_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->unique(['campaign_id', 'supplier_id']);
        });
        Schema::table('requests', function (Blueprint $table) {
            $table->dropUnique(['campaign_id', 'supplier_id', 'period']);
        });
    }
};
