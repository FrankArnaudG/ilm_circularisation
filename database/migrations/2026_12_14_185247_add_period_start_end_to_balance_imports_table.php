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
        Schema::table('balance_imports', function (Blueprint $table) {
            // Intervalle de dates complet (jour/mois/année) couvert par la
            // balance, saisi librement par l'utilisateur. « period » (AAAA-MM,
            // voir CLAUDE.md §5) reste dérivé de period_end pour les campagnes,
            // le regroupement et le stockage, qui s'appuient dessus partout.
            $table->date('period_start')->nullable()->after('period');
            $table->date('period_end')->nullable()->after('period_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('balance_imports', function (Blueprint $table) {
            $table->dropColumn(['period_start', 'period_end']);
        });
    }
};
