<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan dan pencatatan pembayaran (SRS §4.9). Selain kolom SRS, disiapkan juga
 * pencatat pembatalan pengajuan dan waktu penandaan Paid untuk jejak audit (BR-FIN-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('collaboration_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_type_id')->constrained('payment_types')->restrictOnDelete();
            $table->decimal('total_amount', 15, 2);
            $table->text('reason');
            $table->string('recipient_name');
            $table->string('bank_name')->nullable();
            $table->text('bank_account_number')->nullable(); // terenkripsi
            $table->text('bank_account_holder')->nullable(); // terenkripsi
            $table->string('status', 20)->index();
            $table->text('cancelled_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_terms', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('payment_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('name', 100);
            $table->decimal('amount', 15, 2);
            $table->date('due_date')->nullable()->index();
            $table->string('status', 10)->index();
            $table->date('paid_at')->nullable()->index();
            $table->string('payment_reference', 100)->nullable();
            $table->foreignId('marked_paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('marked_paid_at')->nullable();
            $table->timestamps();
            $table->unique(['payment_request_id', 'sequence']);
        });

        Schema::create('payment_request_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_request_notes');
        Schema::dropIfExists('payment_terms');
        Schema::dropIfExists('payment_requests');
    }
};
