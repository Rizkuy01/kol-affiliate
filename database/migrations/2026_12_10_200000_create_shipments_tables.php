<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengiriman (SRS §4.7). Selain tabel SRS, disiapkan juga:
 * - `shipment_status_histories.source` (manual/api) dan `shipment_tracking_events`
 *   untuk pelacakan otomatis lewat API ekspedisi di V1.1;
 * - `shipment_notes` untuk catatan kendala/follow-up yang bertambah (FR-SHP-07);
 * - `receipt_confirmations` untuk konfirmasi terima dari portal talent (FR-PTL-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('collaboration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->foreignId('talent_address_id')->nullable()->constrained('talent_addresses')->nullOnDelete();
            $table->string('awb_number', 100)->nullable()->index();
            // Snapshot alamat saat dibuat: perubahan alamat talent tidak mengubah pengiriman lama.
            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->text('address_text');
            $table->date('shipped_at')->nullable();
            $table->date('estimated_arrival')->nullable();
            $table->date('received_at')->nullable();
            $table->string('status', 30)->index();
            $table->timestamp('last_status_changed_at')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_allocation_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['shipment_id', 'product_allocation_id']);
        });

        Schema::create('shipment_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->boolean('is_correction')->default(false);
            $table->string('source', 10)->default('manual'); // manual | api
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->index(['shipment_id', 'changed_at']);
        });

        Schema::create('shipment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 50);
            $table->timestamp('occurred_at');
            $table->string('status_code', 50)->nullable();
            $table->string('description', 500);
            $table->string('location')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
            $table->unique(['shipment_id', 'provider', 'occurred_at', 'status_code']);
        });

        Schema::create('receipt_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('received_at');
            $table->timestamp('confirmed_at');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | verified | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_confirmations');
        Schema::dropIfExists('shipment_tracking_events');
        Schema::dropIfExists('shipment_notes');
        Schema::dropIfExists('shipment_status_histories');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
