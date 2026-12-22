<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un rattachement entité/fournisseur saisi depuis le Référentiel (modale
 * « Entités ») ne génère plus de code auxiliaire fictif (décision produit :
 * ces codes inventés ne correspondent à aucun compte réel et n'aidaient donc
 * jamais le rapprochement automatique d'une balance importée). Le vrai
 * matching par compte auxiliaire, lui, reste alimenté uniquement par la
 * colonne « Auxiliary account » du fichier d'import référentiel (voir
 * SupplierReferentialImportService) ou par un import de balance lui-même
 * (voir BalanceImportService). account_code devient donc nullable : null
 * signifie "rattachement manuel sans code connu".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_mappings', function (Blueprint $table) {
            $table->string('account_code')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('account_mappings', function (Blueprint $table) {
            $table->string('account_code')->nullable(false)->change();
        });
    }
};
