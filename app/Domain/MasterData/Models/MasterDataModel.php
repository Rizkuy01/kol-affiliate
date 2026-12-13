<?php

namespace App\Domain\MasterData\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\MasterData\Enums\MasterDataType;
use App\Domain\Shared\Enums\DocumentCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Dasar model master data: nama, kode unik, dan status aktif.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property bool $is_active
 */
abstract class MasterDataModel extends Model
{
    use LogsBusinessActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'is_active'];

    /**
     * Sama dengan default kolom, agar nilai lama di activity log tidak kosong.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    public static function activityEntityLabel(): string
    {
        return MasterDataType::fromModel(static::class)->label();
    }

    public function activityDisplayName(): ?string
    {
        return $this->name;
    }

    /**
     * Semua kolom yang dapat diisi dicatat; tidak ada data sensitif di master data.
     *
     * @return list<string>
     */
    protected function activityAttributes(): array
    {
        return $this->getFillable();
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'name' => 'Nama',
            'code' => 'Kode',
            'is_active' => 'Aktif',
            'tracking_url_template' => 'Template URL lacak',
            'required_document_categories' => 'Dokumen wajib',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        if ($attribute !== 'required_document_categories' || ! is_array($value)) {
            return null;
        }

        return $value === []
            ? 'Tidak ada'
            : implode(', ', array_map(fn (string $v) => DocumentCategory::tryFrom($v)?->label() ?? $v, $value));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = Str::lower(trim($value));
    }

    /**
     * Hanya data aktif, untuk pilihan di form operasional.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
