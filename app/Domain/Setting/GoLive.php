<?php

namespace App\Domain\Setting;

use App\Domain\Setting\Models\Setting;
use App\Models\User;

/**
 * Penanda go-live (SRS §10 butir 7 dan 8). Setelah ditandai, perintah
 * app:reset-for-golive menolak berjalan agar data asli tidak terhapus.
 */
final class GoLive
{
    public const KEY = 'golive_completed';

    public static function completed(): bool
    {
        return Setting::query()->where('key', self::KEY)->value('value') === '1';
    }

    public static function markCompleted(?User $by = null): void
    {
        Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => '1', 'updated_by' => $by?->id]);
    }
}
