<?php

namespace App\Http\Resources\Internal;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Spatie\Activitylog\Models\Activity;

/**
 * Satu entri activity log untuk tab Riwayat (FR-LOG-02/04): pelaku, waktu,
 * deskripsi, dan daftar perubahan field dengan label yang mudah dibaca.
 * Nilai data terenkripsi tidak pernah ada di log, hanya nama kelompoknya.
 *
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $properties = $this->properties;
        /** @var class-string|null $model */
        $model = $properties->get('model');
        $labelSource = is_string($model) && in_array(LogsBusinessActivity::class, class_uses_recursive($model), true)
            ? $model
            : null;

        $new = (array) $properties->get('attributes', []);
        $old = (array) $properties->get('old', []);

        $changes = [];
        foreach (array_keys($new + $old) as $key) {
            $changes[] = [
                'field' => $labelSource ? ($labelSource::activityAttributeLabels()[$key] ?? $key) : $key,
                'old' => array_key_exists($key, $old) ? $this->format($labelSource, $key, $old[$key]) : null,
                'new' => array_key_exists($key, $new) ? $this->format($labelSource, $key, $new[$key]) : null,
            ];
        }

        $context = Arr::only((array) $properties->get('context', []), ['ip', 'email', 'file']);

        return [
            'id' => $this->id,
            'description' => $this->description,
            'event' => $this->event,
            'log' => $this->log_name,
            'causer' => $this->causer?->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'changes' => $changes,
            'sensitive' => array_values((array) $properties->get('sensitive', [])),
            'context' => $context === [] ? null : $context,
        ];
    }

    /**
     * @param  class-string|null  $labelSource
     */
    private function format(?string $labelSource, string $key, mixed $value): ?string
    {
        if ($labelSource && ($label = $labelSource::activityValueLabel($key, $value)) !== null) {
            return $label;
        }

        return match (true) {
            $value === null, $value === '' => null,
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => $value === [] ? null : implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)),
            default => (string) $value,
        };
    }
}
