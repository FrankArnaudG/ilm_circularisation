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
        // Une campagne peut désormais mélanger plusieurs périodes : chaque
        // demande (par fournisseur) garde la sienne, indépendamment de
        // `campaigns.period` (qui ne reste exact que pour une campagne
        // mono-période ; sinon elle garde juste une période représentative).
        Schema::table('requests', function (Blueprint $table) {
            $table->string('period')->nullable()->after('supplier_id');
        });

        // Mise à jour par lot, sans jointure dans l'UPDATE lui-même : la
        // syntaxe UPDATE...JOIN n'est pas portable (MySQL seulement, pas
        // SQLite, utilisé en test).
        DB::table('campaigns')->select('id', 'period')->orderBy('id')->each(function ($campaign) {
            DB::table('requests')->where('campaign_id', $campaign->id)->update(['period' => $campaign->period]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table) {
            $table->dropColumn('period');
        });
    }
};
