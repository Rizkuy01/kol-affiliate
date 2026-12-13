<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SRS §4.5. Total nilai barter tidak disimpan; dihitung dari product_allocations.
     */
    public function up(): void
    {
        Schema::create('collaborations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('reference_no', 20)->unique();
            $table->foreignId('talent_id')->constrained('talents');
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns');
            $table->string('type', 20);
            $table->date('agreement_date')->nullable();
            $table->foreignId('pic_user_id')->constrained('users');
            $table->string('status', 20)->default('draft')->index();
            $table->string('status_before_hold', 20)->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('notes_for_talent')->nullable();
            $table->text('completion_exception_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaborations');
    }
};
