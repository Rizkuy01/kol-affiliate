<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SRS §4.6. Nilai dalam rupiah penuh. V1.0 tidak mengelola stok gudang (BRD OI-05).
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('sku', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 100)->nullable()->index();
            $table->unsignedBigInteger('reference_value')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // `unit_value` adalah snapshot nilai saat dialokasikan (BR-PRD-04).
        Schema::create('product_allocations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('collaboration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_value');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['collaboration_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_allocations');
        Schema::dropIfExists('products');
    }
};
