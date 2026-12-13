<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda notifikasi terjadwal sudah dikirim, agar N-06/N-07 dikirim sekali per konten
 * dan N-08 sekali per periode macet (SRS katalog notifikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliverables', function (Blueprint $table) {
            $table->timestamp('due_soon_notified_at')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->timestamp('stuck_notified_at')->nullable();
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['notifiable_type', 'notifiable_id', 'read_at']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('stuck_notified_at');
        });

        Schema::table('deliverables', function (Blueprint $table) {
            $table->dropColumn(['due_soon_notified_at', 'overdue_notified_at']);
        });
    }
};
