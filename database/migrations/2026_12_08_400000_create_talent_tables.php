<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Talent beserta akun sosial, alamat, niche (SRS §4.3), undangan portal
 * (§4.2 `talent_invitations`), dan lampiran polimorfik (§4.10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talents', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable()->index();
            $table->boolean('is_kol')->default(false);
            $table->boolean('is_affiliate')->default(false);
            $table->string('status', 20)->default('prospect')->index();
            // Kolom terenkripsi (SRS §3.9): text karena hasil enkripsi panjang.
            $table->text('npwp')->nullable();
            $table->string('bank_name')->nullable();
            $table->text('bank_account_number')->nullable();
            $table->text('bank_account_holder')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('talent_social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
            $table->foreignId('platform_id')->constrained()->restrictOnDelete();
            $table->string('username', 100);
            $table->string('url')->nullable();
            $table->unsignedBigInteger('followers')->nullable();
            $table->timestamps();

            $table->index(['platform_id', 'username']);
        });

        Schema::create('talent_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
            $table->string('label', 50);
            $table->string('recipient_name');
            $table->string('phone', 30);
            $table->text('address_line');
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('talent_niche', function (Blueprint $table) {
            $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
            $table->foreignId('niche_id')->constrained()->restrictOnDelete();
            $table->primary(['talent_id', 'niche_id']);
        });

        Schema::create('talent_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_id')->constrained('talents')->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->morphs('attachable');
            $table->string('category', 30);
            $table->boolean('is_sensitive')->default(false);
            $table->string('disk', 30);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('talent_invitations');
        Schema::dropIfExists('talent_niche');
        Schema::dropIfExists('talent_addresses');
        Schema::dropIfExists('talent_social_accounts');
        Schema::dropIfExists('talents');
    }
};
