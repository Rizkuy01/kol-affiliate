<?php

namespace App\Domain\Setting\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu nilai ambang batas yang pernah diubah (FR-SET-03). Dibaca lewat Settings.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 * @property int|null $updated_by
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'updated_by'];
}
