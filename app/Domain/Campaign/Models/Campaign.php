<?php

namespace App\Domain\Campaign\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Campaign: pengelompokan collaboration dalam satu periode (SRS §4.4).
 *
 * @property int $id
 * @property string $ulid
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string|null $objective
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property int $pic_user_id
 * @property CampaignStatus $status
 */
#[UseFactory(CampaignFactory::class)]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity, SoftDeletes;

    /**
     * `code` dan `status` diisi lewat action, bukan dari input form.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'description', 'objective', 'start_date', 'end_date', 'pic_user_id'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => CampaignStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * @return HasMany<Collaboration, $this>
     */
    public function collaborations(): HasMany
    {
        return $this->hasMany(Collaboration::class);
    }

    /** Collaboration hanya dapat dihubungkan ke campaign yang belum selesai/dibatalkan. */
    public function acceptsCollaborations(): bool
    {
        return ! $this->trashed() && ! $this->status->isFinal();
    }

    // --- Activity log (FR-LOG) ---

    public static function activityEntityLabel(): string
    {
        return 'Campaign';
    }

    protected function activityAttributes(): array
    {
        return ['code', 'name', 'description', 'objective', 'start_date', 'end_date', 'pic_user_id', 'status'];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'code' => 'Kode',
            'name' => 'Nama',
            'description' => 'Deskripsi',
            'objective' => 'Tujuan',
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'pic_user_id' => 'PIC',
            'status' => 'Status',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'status' && is_string($value) => CampaignStatus::tryFrom($value)?->label(),
            $attribute === 'pic_user_id' && $value !== null => User::query()->whereKey($value)->value('name'),
            in_array($attribute, ['start_date', 'end_date'], true) && is_string($value) => CarbonImmutable::parse($value)->translatedFormat('d M Y'),
            default => null,
        };
    }
}
