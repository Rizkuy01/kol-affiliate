<?php

namespace App\Domain\ActivityLog\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Mencatat create/update/delete entitas bisnis ke activity log (FR-LOG-01/02).
 *
 * - Hanya atribut dari `activityAttributes()` yang dicatat, dan hanya yang berubah.
 * - Atribut terenkripsi dari `sensitiveActivityAttributes()` tidak pernah dicatat
 *   nilainya; log hanya menyimpan nama kelompoknya, mis. "Data rekening" (FR-LOG-03).
 * - Model anak (alamat, akun sosial) dapat mengarahkan log ke induknya melalui
 *   `activitySubject()`, agar tampil di tab Riwayat induk (FR-LOG-04).
 *
 * @mixin Model
 */
trait LogsBusinessActivity
{
    use LogsActivity {
        attributeValuesToBeLogged as protected spatieAttributeValuesToBeLogged;
    }

    /**
     * Nama entitas untuk deskripsi log, mis. "Talent" atau "Alamat".
     */
    abstract public static function activityEntityLabel(): string;

    /**
     * Atribut yang dicatat. Relasi memakai notasi titik, mis. `platform.name`.
     *
     * @return list<string>
     */
    abstract protected function activityAttributes(): array;

    /**
     * Label atribut untuk tampilan Riwayat.
     *
     * @return array<string, string>
     */
    public static function activityAttributeLabels(): array
    {
        return [];
    }

    /**
     * Teks tampilan untuk nilai atribut tertentu (mis. label enum). Null = format bawaan.
     */
    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return null;
    }

    /**
     * Atribut terenkripsi => nama kelompok yang dicatat saat atribut itu berubah.
     *
     * @return array<string, string>
     */
    protected function sensitiveActivityAttributes(): array
    {
        return [];
    }

    /**
     * Model yang menjadi subjek log. Model anak mengembalikan induknya.
     */
    public function activitySubject(): Model
    {
        return $this;
    }

    /**
     * Nama singkat entri untuk deskripsi log anak, mis. label alamat. Null = tanpa nama.
     */
    public function activityDisplayName(): ?string
    {
        return null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('data')
            ->logOnly($this->activityAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $event) => $this->activityDescription($event));
    }

    /**
     * @return array<string, mixed>
     */
    public function attributeValuesToBeLogged(string $processingEvent): array
    {
        $changes = $this->spatieAttributeValuesToBeLogged($processingEvent);

        $groups = $this->changedSensitiveGroups($processingEvent);

        if ($groups !== []) {
            $changes['sensitive'] = $groups;
        }

        return $changes;
    }

    /**
     * Perubahan yang hanya menyentuh data terenkripsi tetap dicatat (tanpa nilainya).
     *
     * @param  array<string, mixed>  $changes
     */
    public function isLogEmpty(array $changes): bool
    {
        return empty($changes['attributes'] ?? [])
            && empty($changes['old'] ?? [])
            && empty($changes['sensitive'] ?? []);
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $properties = $activity->properties;

        // Log manual (ActivityRecorder) sudah mengisi `model`; jangan ditimpa.
        if (! $properties->has('model')) {
            $properties = $properties->put('model', static::class);

            $subject = $this->activitySubject();

            if ($subject !== $this) {
                $activity->subject()->associate($subject);
                $properties = $properties->put('entity', static::activityEntityLabel());
            }
        }

        $activity->properties = $properties;
    }

    protected function activityDescription(string $event): string
    {
        $name = $this->activityDisplayName();
        $entity = static::activityEntityLabel().($name ? " \"{$name}\"" : '');

        return match ($event) {
            'created' => "{$entity} ditambahkan",
            'updated' => "{$entity} diubah",
            'deleted' => "{$entity} dihapus",
            'restored' => "{$entity} dipulihkan",
            default => "{$entity}: {$event}",
        };
    }

    /**
     * @return list<string>
     */
    private function changedSensitiveGroups(string $event): array
    {
        $groups = [];

        foreach ($this->sensitiveActivityAttributes() as $attribute => $group) {
            $changed = match ($event) {
                // Saat event `created`, original belum disinkronkan; baca atribut mentah.
                'created' => filled($this->getAttributes()[$attribute] ?? null),
                'updated' => $this->wasChanged($attribute),
                default => false,
            };

            if ($changed) {
                $groups[] = $group;
            }
        }

        return array_values(array_unique($groups));
    }
}
