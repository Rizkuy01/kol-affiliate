<?php

namespace App\Domain\Setting;

use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Pembaca ambang batas sistem. Nilai disimpan di cache bersama (dibersihkan saat diubah)
 * dan diingat selama satu request/job; binding-nya `scoped`, jadi queue worker membaca
 * ulang untuk setiap job.
 */
class Settings
{
    private const CACHE_KEY = 'settings.values';

    /** @var array<string, string>|null */
    private ?array $values = null;

    public static function int(SettingKey $key): int
    {
        return app(self::class)->get($key);
    }

    public function get(SettingKey $key): int
    {
        $this->values ??= Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());

        $value = $this->values[$key->value] ?? null;

        return is_numeric($value) ? (int) $value : $key->default();
    }

    /**
     * @return array<string, int>
     */
    public function all(): array
    {
        return collect(SettingKey::cases())->mapWithKeys(fn (SettingKey $key) => [$key->value => $this->get($key)])->all();
    }

    public function flush(): void
    {
        $this->values = null;
        Cache::forget(self::CACHE_KEY);
    }
}
