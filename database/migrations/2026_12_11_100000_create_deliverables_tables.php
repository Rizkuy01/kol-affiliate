<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konten dan deliverables (SRS §4.8). Selain tabel SRS, disiapkan juga:
 * - `deliverables.draft_url` dan `last_status_changed_at` (konten wajib di-approve, OI-03);
 * - `deliverable_status_histories` untuk riwayat status dan laporan ketepatan waktu;
 * - `content_submissions.type` (draft/final) untuk kiriman talent dari portal (FR-PTL-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliverables', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('collaboration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('platform_id')->constrained('platforms')->restrictOnDelete();
            $table->foreignId('content_format_id')->constrained('content_formats')->restrictOnDelete();
            $table->string('title');
            $table->text('brief')->nullable();
            $table->date('deadline')->index();
            $table->string('status', 30)->index();
            $table->string('draft_url', 2048)->nullable();
            $table->string('content_url', 2048)->nullable();
            $table->date('published_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_status_changed_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('deliverable_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->boolean('is_correction')->default(false);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->index(['deliverable_id', 'changed_at']);
        });

        Schema::create('deliverable_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained()->cascadeOnDelete();
            $table->string('visibility', 10); // internal | talent
            $table->text('body');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('content_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('final'); // draft | final
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('url', 2048);
            $table->date('published_at')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10)->default('pending')->index(); // pending | accepted | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_submissions');
        Schema::dropIfExists('deliverable_notes');
        Schema::dropIfExists('deliverable_status_histories');
        Schema::dropIfExists('deliverables');
    }
};
