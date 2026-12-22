<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circularization_lines', function (Blueprint $table) {
            // Note interne du préparateur/réviseur, distincte du commentaire du
            // fournisseur (`comment`) : justification de l'écart ou motif de refus.
            $table->text('internal_note')->nullable()->after('comment');
        });
    }

    public function down(): void
    {
        Schema::table('circularization_lines', function (Blueprint $table) {
            $table->dropColumn('internal_note');
        });
    }
};
