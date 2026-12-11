<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto penerimaan dari talent disimpan sebagai lampiran pengiriman (bukti terima);
 * kolom ini menautkannya ke konfirmasinya agar ikut dihapus bila konfirmasi ditolak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_confirmations', function (Blueprint $table) {
            $table->foreignId('attachment_id')->nullable()->after('note')->constrained('attachments')->nullOnDelete();
            $table->index(['shipment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('receipt_confirmations', function (Blueprint $table) {
            $table->dropIndex(['shipment_id', 'status']);
            $table->dropConstrainedForeignId('attachment_id');
        });
    }
};
