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
        Schema::create('circularization_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();

            // Snapshot figé à la création de la campagne : une réimportation de
            // balance ne modifie jamais une campagne existante (CLAUDE.md §4.1).
            $table->bigInteger('book_balance_snapshot');

            // Renseignés plus tard, à la saisie fournisseur (étape 4/5).
            $table->bigInteger('declared_amount')->nullable();
            $table->string('declared_direction')->nullable();
            $table->bigInteger('normalized_balance')->nullable();
            $table->bigInteger('gap')->nullable();

            $table->enum('status', [
                'NON_ENVOYE', 'ENVOYE', 'OUVERT', 'BROUILLON', 'RECU',
                'RECIPROQUE', 'ECART_A_JUSTIFIER', 'ECART_EXPLIQUE',
                'ECART_NON_EXPLIQUE', 'VALIDE',
            ])->default('NON_ENVOYE');

            // Pas de contrainte FK pour l'instant : la table "files" n'existe pas
            // encore (étape dépôt de pièce jointe, à venir).
            $table->unsignedBigInteger('file_id')->nullable();

            $table->text('comment')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['request_id', 'entity_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('circularization_lines');
    }
};
