<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-PDP-03/04: penanda talent yang sudah dianonimkan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talents', function (Blueprint $table) {
            $table->timestamp('anonymized_at')->nullable()->after('internal_notes');
            $table->foreignId('anonymized_by')->nullable()->after('anonymized_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('talents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anonymized_by');
            $table->dropColumn('anonymized_at');
        });
    }
};
