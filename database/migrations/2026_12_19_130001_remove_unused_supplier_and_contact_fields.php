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
        // Fonctionnalité contact d'escalade entièrement supprimée (décision
        // produit) : les lignes existantes doivent disparaître avant de
        // retirer la colonne "name"/"phone" ci-dessous, pour ne garder aucune
        // trace de données liées à un rôle qui n'existe plus applicativement.
        DB::table('supplier_contacts')->where('role', 'escalation')->delete();

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn([
                'iban', 'bic', 'address_street', 'address_city',
                'address_zipcode', 'address_country', 'vat_number', 'naf_code',
            ]);
        });

        Schema::table('supplier_contacts', function (Blueprint $table) {
            $table->dropColumn(['name', 'phone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('iban')->nullable()->after('unified_name');
            $table->string('bic')->nullable()->after('iban');
            $table->string('address_street')->nullable()->after('siret');
            $table->string('address_city')->nullable()->after('address_street');
            $table->string('address_zipcode')->nullable()->after('address_city');
            $table->string('address_country')->nullable()->after('address_zipcode');
            $table->string('vat_number')->nullable()->after('address_country');
            $table->string('naf_code')->nullable()->after('vat_number');
        });

        Schema::table('supplier_contacts', function (Blueprint $table) {
            $table->string('name')->nullable()->after('supplier_id');
            $table->string('phone')->nullable()->after('email');
        });
    }
};
