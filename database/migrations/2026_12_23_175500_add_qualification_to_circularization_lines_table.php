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
        Schema::table('circularization_lines', function (Blueprint $table) {
            // Persiste le type de qualification (expliqué / non expliqué)
            // indépendamment du statut courant : une fois la ligne validée,
            // status devient "VALIDE" et perd cette information si elle n'est
            // pas conservée ailleurs (voir ReconciliationReviewService).
            $table->string('qualification')->nullable()->after('internal_note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('circularization_lines', function (Blueprint $table) {
            $table->dropColumn('qualification');
        });
    }
};
