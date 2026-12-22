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
        Schema::create('supplier_entity_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            // Nom de l'entité tel que le fournisseur la connaît (cas MCI : "I LOVE MOBILE").
            $table->string('name_at_supplier');
            $table->string('customer_account_at_supplier')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'entity_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_entity_aliases');
    }
};
