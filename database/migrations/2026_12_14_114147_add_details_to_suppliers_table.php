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
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('iban')->nullable()->after('unified_name');
            $table->string('bic')->nullable()->after('iban');
            $table->string('siret')->nullable()->after('bic');
            $table->string('address_street')->nullable()->after('siret');
            $table->string('address_city')->nullable()->after('address_street');
            $table->string('address_zipcode')->nullable()->after('address_city');
            $table->string('address_country')->nullable()->after('address_zipcode');
            $table->string('vat_number')->nullable()->after('address_country');
            $table->string('naf_code')->nullable()->after('vat_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn([
                'iban', 'bic', 'siret', 'address_street', 'address_city',
                'address_zipcode', 'address_country', 'vat_number', 'naf_code',
            ]);
        });
    }
};
