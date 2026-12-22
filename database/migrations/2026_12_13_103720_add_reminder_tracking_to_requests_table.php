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
        Schema::table('requests', function (Blueprint $table) {
            // Date du tout premier envoi, jamais réécrite : sert de point de
            // départ aux échéances de relance (ex. J+5, J+10 — CLAUDE.md §5
            // étape 7), contrairement à last_sent_at qui avance à chaque envoi.
            $table->timestamp('first_sent_at')->nullable()->after('last_sent_at');
            $table->unsignedTinyInteger('reminder_count')->default(0)->after('email_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropColumn(['first_sent_at', 'reminder_count']);
        });
    }
};
