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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            // Format AAAA-MM (CLAUDE.md §5, étape 2).
            $table->string('period');
            $table->date('cutoff_date');
            $table->date('due_date');
            // Tolérance d'écart en centimes. Défaut 0,05 € (CLAUDE.md §6/§7).
            $table->integer('tolerance_cents')->default(5);
            $table->json('reminder_schedule')->nullable();
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
