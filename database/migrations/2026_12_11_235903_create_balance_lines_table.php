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
        Schema::create('balance_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('balance_imports')->cascadeOnDelete();
            $table->string('account_code');
            $table->string('label');
            // Montants en centimes entiers, jamais en flottant (CLAUDE.md §7/§16).
            $table->bigInteger('signed_balance');
            $table->bigInteger('prev_signed_balance')->nullable();
            // Null = compte non reconnu, file "à affecter" (CLAUDE.md §5, étape 1).
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balance_lines');
    }
};
