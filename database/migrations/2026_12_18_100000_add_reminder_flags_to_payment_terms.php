<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda pengingat termin (N-18, N-19): setiap termin masuk ringkasan pengingat sekali.
 * Direset bila jatuh tempo diubah atau tanda dibayar dikoreksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_terms', function (Blueprint $table) {
            $table->timestamp('due_soon_notified_at')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_terms', function (Blueprint $table) {
            $table->dropColumn(['due_soon_notified_at', 'overdue_notified_at']);
        });
    }
};
