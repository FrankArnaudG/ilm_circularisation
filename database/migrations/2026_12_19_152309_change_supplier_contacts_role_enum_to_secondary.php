<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un fournisseur peut avoir plusieurs e-mails de contact (CLAUDE.md : le
 * premier reçoit l'invitation en "À", les suivants sont mis en copie,
 * décision produit) : remplace l'ancien rôle "escalation" (fonctionnalité
 * entièrement supprimée) par "secondary", qui autorise plusieurs lignes par
 * fournisseur (contrairement à "primary", qui reste unique par fournisseur
 * au niveau applicatif). Laravel 10+ modifie une colonne enum nativement
 * (MySQL : ALTER MODIFY ; SQLite : reconstruction de table), sans
 * doctrine/dbal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_contacts', function (Blueprint $table) {
            $table->enum('role', ['primary', 'secondary'])->default('primary')->change();
        });
    }

    public function down(): void
    {
        Schema::table('supplier_contacts', function (Blueprint $table) {
            $table->enum('role', ['primary', 'escalation'])->default('primary')->change();
        });
    }
};
