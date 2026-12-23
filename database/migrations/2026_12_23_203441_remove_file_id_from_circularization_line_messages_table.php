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
        Schema::table('circularization_line_messages', function (Blueprint $table) {
            // Remplacé par circularization_line_message_attachments (plusieurs
            // pièces jointes possibles par message).
            $table->dropForeign(['file_id']);
            $table->dropColumn('file_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('circularization_line_messages', function (Blueprint $table) {
            $table->foreignId('file_id')->nullable()->after('body')->constrained('files')->nullOnDelete();
        });
    }
};
