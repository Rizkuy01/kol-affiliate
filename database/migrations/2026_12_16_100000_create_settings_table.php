<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ambang batas sistem yang dapat diatur Superadmin (SRS §5.12, FR-SET-03).
 * Baris hanya ada untuk nilai yang pernah diubah; selebihnya memakai default di SettingKey.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            // Id angka: activity log merujuk subjek lewat subject_id (bigint).
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
