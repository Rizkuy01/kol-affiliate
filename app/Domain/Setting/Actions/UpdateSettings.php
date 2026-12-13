<?php

namespace App\Domain\Setting\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Models\Setting;
use App\Domain\Setting\Settings;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan ambang batas (FR-SET-03). Hanya nilai yang berubah yang disimpan dan dicatat
 * di activity log, satu entri per nilai, dengan nilai lama dan baru.
 */
class UpdateSettings
{
    public function __construct(
        private readonly Settings $settings,
        private readonly ActivityRecorder $recorder,
    ) {}

    /**
     * @param  array<string, int>  $values  Key SettingKey => nilai baru (sudah divalidasi).
     * @return int Jumlah nilai yang berubah.
     */
    public function handle(array $values, User $by): int
    {
        $changes = [];

        foreach (SettingKey::cases() as $key) {
            if (! array_key_exists($key->value, $values)) {
                continue;
            }

            $old = $this->settings->get($key);
            $new = (int) $values[$key->value];

            if ($old !== $new) {
                $changes[] = [$key, $old, $new];
            }
        }

        if ($changes === []) {
            return 0;
        }

        DB::transaction(function () use ($changes, $by) {
            foreach ($changes as [$key, $old, $new]) {
                $setting = Setting::query()->updateOrCreate(['key' => $key->value], ['value' => (string) $new, 'updated_by' => $by->id]);

                $this->recorder->changes(
                    $setting,
                    "{$key->label()} diubah",
                    [$key->label() => $key->format($new)],
                    [$key->label() => $key->format($old)],
                );
            }
        });

        $this->settings->flush();

        return count($changes);
    }
}
