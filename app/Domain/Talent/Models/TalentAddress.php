<?php

namespace App\Domain\Talent\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Shared\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alamat pengiriman talent; satu ditandai utama (BR-TAL-08). Lognya masuk ke Riwayat talent.
 *
 * @property int $id
 * @property int $talent_id
 * @property string $label
 * @property string $recipient_name
 * @property string $phone
 * @property string $address_line
 * @property string $city
 * @property string $province
 * @property string|null $postal_code
 * @property bool $is_primary
 */
class TalentAddress extends Model
{
    use LogsBusinessActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['label', 'recipient_name', 'phone', 'address_line', 'city', 'province', 'postal_code', 'is_primary'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_primary' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => PhoneNumber::normalize($value));
    }

    /**
     * @return BelongsTo<Talent, $this>
     */
    public function talent(): BelongsTo
    {
        return $this->belongsTo(Talent::class)->withTrashed();
    }

    public static function activityEntityLabel(): string
    {
        return 'Alamat';
    }

    public function activitySubject(): Model
    {
        return $this->talent;
    }

    public function activityDisplayName(): ?string
    {
        return $this->label;
    }

    protected function activityAttributes(): array
    {
        return $this->getFillable();
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'label' => 'Label',
            'recipient_name' => 'Penerima',
            'phone' => 'Telepon',
            'address_line' => 'Alamat',
            'city' => 'Kota/Kabupaten',
            'province' => 'Provinsi',
            'postal_code' => 'Kode pos',
            'is_primary' => 'Alamat utama',
        ];
    }
}
