<?php

namespace App\Domain\MasterData\Models;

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
    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'is_active'];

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
