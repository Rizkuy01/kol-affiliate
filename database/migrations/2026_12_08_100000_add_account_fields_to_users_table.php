<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kolom akun sesuai SRS §4.2.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('ulid', 26)->nullable()->after('id');
            $table->boolean('is_active')->default(true)->after('password');
            $table->timestamp('privacy_accepted_at')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('privacy_accepted_at');
        });

        DB::table('users')->whereNull('ulid')->orderBy('id')->each(function (object $user) {
            DB::table('users')->where('id', $user->id)->update([
                'ulid' => strtolower((string) Str::ulid()),
                'email' => Str::lower($user->email),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->char('ulid', 26)->nullable(false)->change();
            $table->unique('ulid');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['ulid']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['ulid', 'is_active', 'privacy_accepted_at', 'last_login_at']);
        });
    }
};
