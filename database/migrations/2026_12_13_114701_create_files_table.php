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
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            // Chemin sur le disque privé (jamais public — CLAUDE.md §13).
            $table->string('storage_key');
            $table->string('original_name');
            // Convention CLAUDE.md §4.2 : <Période>_<Nom entité>_<Nom fournisseur>.<ext>
            $table->string('normalized_name');
            // Type réel détecté (fileinfo), pas seulement l'extension (CLAUDE.md §5 étape 5).
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('checksum');
            // Pas de moteur antivirus branché pour l'instant (limitation connue) :
            // 'not_scanned' par défaut, en attente d'une intégration future.
            $table->string('scan_status')->default('not_scanned');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
