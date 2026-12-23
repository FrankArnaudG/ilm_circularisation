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
        Schema::create('circularization_line_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('circularization_lines')->cascadeOnDelete();
            // 'interne' = envoyé par l'équipe comptable, 'fournisseur' = réponse
            // du fournisseur sur le portail public de conversation.
            $table->string('sender');
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->foreignId('file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('circularization_line_messages');
    }
};
