<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Arr;
use RuntimeException;

/**
 * Isi data demo (produk, campaign, ide konten, link konten) dari satu file tema
 * di database/seeders/data. Mesin seeder tidak berubah bila tema diganti.
 */
final class DemoTheme
{
    public const DEFAULT = 'little-joy';

    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    public static function get(string $key, ?string $theme = null): mixed
    {
        $data = self::load($theme ?? self::DEFAULT);

        if (! Arr::has($data, $key)) {
            throw new RuntimeException("Tema demo tidak punya kunci [{$key}].");
        }

        return Arr::get($data, $key);
    }

    /**
     * Seeder demo boleh berjalan di local, atau di server lain bila DEMO_DATA=true.
     * Production selalu ditolak.
     */
    public static function allowed(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        return app()->environment('local', 'testing') || (bool) config('app.demo_data');
    }

    /**
     * @return array<string, mixed>
     */
    private static function load(string $theme): array
    {
        return self::$cache[$theme] ??= require database_path("seeders/data/{$theme}.php");
    }
}
