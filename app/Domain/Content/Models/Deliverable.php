<?php

namespace App\Domain\Content\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Settings;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\DeliverableFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Deliverable konten untuk satu collaboration (SRS §4.8, FR-CNT-01..07).
 * Status diubah lewat ChangeDeliverableStatus; penanda deadline dihitung saat ditampilkan.
 *
 * @property int $id
 * @property string $ulid
 * @property int $collaboration_id
 * @property int $platform_id
 * @property int $content_format_id
 * @property string $title
 * @property string|null $brief
 * @property CarbonImmutable $deadline
 * @property DeliverableStatus $status
 * @property string|null $draft_url
 * @property string|null $content_url
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $verified_at
 * @property int|null $verified_by
 * @property CarbonImmutable $last_status_changed_at
 * @property int|null $created_by
 */
#[UseFactory(DeliverableFactory::class)]
class Deliverable extends Model
{
    /** @use HasFactory<DeliverableFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity;

    /** Tanggal "hari ini" untuk deadline mengikuti WIB (FR-CNT-06). */
    public const TIMEZONE = 'Asia/Jakarta';

    public const FLAG_OVERDUE = 'overdue';

    public const FLAG_DUE_SOON = 'due_soon';

    /**
     * Status, URL tayang, dan verifikasi diisi lewat action.
     *
     * @var list<string>
     */
    protected $fillable = ['platform_id', 'content_format_id', 'title', 'brief', 'deadline', 'draft_url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliverableStatus::class,
            'deadline' => 'immutable_date',
            'published_at' => 'immutable_date',
            'verified_at' => 'immutable_datetime',
            'last_status_changed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Collaboration, $this>
     */
    public function collaboration(): BelongsTo
    {
        return $this->belongsTo(Collaboration::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Platform, $this>
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    /**
     * @return BelongsTo<ContentFormat, $this>
     */
    public function contentFormat(): BelongsTo
    {
        return $this->belongsTo(ContentFormat::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<DeliverableStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(DeliverableStatusHistory::class)->latest('changed_at')->latest('id');
    }

    /**
     * @return HasMany<DeliverableNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(DeliverableNote::class)->latest('id');
    }

    /**
     * @return HasMany<ContentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(ContentSubmission::class)->latest('id');
    }

    /**
     * Kiriman terakhir dari talent, apa pun statusnya. Hanya boleh ada satu kiriman
     * menunggu per konten, jadi kiriman menunggu selalu yang terakhir.
     *
     * @return HasOne<ContentSubmission, $this>
     */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(ContentSubmission::class)->latestOfMany();
    }

    /**
     * @return HasOne<ContentSubmission, $this>
     */
    public function pendingSubmission(): HasOne
    {
        return $this->hasOne(ContentSubmission::class)->where('status', ContentSubmission::STATUS_PENDING);
    }

    /** Konten yang tidak sedang menunggu pemeriksaan kiriman talent. */
    public function scopeWithoutPendingSubmission(Builder $query): void
    {
        $query->whereDoesntHave('submissions', fn (Builder $q) => $q->where('status', ContentSubmission::STATUS_PENDING));
    }

    /** Konten dengan kiriman talent (draft atau link tayang) yang menunggu dicek tim. */
    public function scopeWithPendingSubmission(Builder $query): void
    {
        $query->whereHas('submissions', fn (Builder $q) => $q->where('status', ContentSubmission::STATUS_PENDING));
    }

    /** Produk sudah diterima talent, tetapi kontennya belum tayang (BR-DASH-02). */
    public function scopeReceivedNotPublished(Builder $query): void
    {
        $query->whereIn('status', DeliverableStatus::openValues())
            ->whereHas('collaboration.shipments', fn (Builder $q) => $q->where('status', ShipmentStatus::Delivered->value));
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /** Terlambat: hari ini (WIB) sudah lewat deadline dan konten belum final. */
    public function isOverdue(): bool
    {
        return $this->status->tracksDeadline() && $this->deadline->toDateString() < self::today()->toDateString();
    }

    /** Batas hari sebelum deadline untuk penanda Mendekati Deadline (Pengaturan → Sistem). */
    public static function dueSoonDays(): int
    {
        return Settings::int(SettingKey::DeadlineWarningDays);
    }

    /** Mendekati deadline: deadline dalam ≤ N hari dan konten belum final. */
    public function isDueSoon(): bool
    {
        if (! $this->status->tracksDeadline() || $this->isOverdue()) {
            return false;
        }

        return $this->deadline->toDateString() <= self::today()->addDays(self::dueSoonDays())->toDateString();
    }

    public function deadlineFlag(): ?string
    {
        return match (true) {
            $this->isOverdue() => self::FLAG_OVERDUE,
            $this->isDueSoon() => self::FLAG_DUE_SOON,
            default => null,
        };
    }

    /** Selisih hari ke deadline (negatif = lewat), hanya untuk konten yang belum final. */
    public function daysToDeadline(): ?int
    {
        if (! $this->status->tracksDeadline()) {
            return null;
        }

        return (int) self::today()->diffInDays(CarbonImmutable::parse($this->deadline->toDateString(), self::TIMEZONE), false);
    }

    /** Tayang tepat waktu: tanggal tayang tidak melewati deadline. */
    public function publishedOnTime(): ?bool
    {
        return $this->status === DeliverableStatus::Published && $this->published_at
            ? $this->published_at->toDateString() <= $this->deadline->toDateString()
            : null;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', DeliverableStatus::openValues());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->open()->where('deadline', '<', self::today()->toDateString());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeDueSoon(Builder $query): void
    {
        // Batas atas memakai "<" hari berikutnya: kolom tanggal bisa tersimpan beserta jam (mis. SQLite).
        $query->open()
            ->where('deadline', '>=', self::today()->toDateString())
            ->where('deadline', '<', self::today()->addDays(self::dueSoonDays() + 1)->toDateString());
    }

    // --- Activity log (FR-LOG): perubahan data tercatat di riwayat konten ---

    public static function activityEntityLabel(): string
    {
        return 'Konten';
    }

    public function activityDisplayName(): ?string
    {
        return $this->title;
    }

    protected function activityAttributes(): array
    {
        return ['platform_id', 'content_format_id', 'title', 'brief', 'deadline', 'draft_url', 'content_url', 'published_at'];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'platform_id' => 'Platform',
            'content_format_id' => 'Format',
            'title' => 'Judul',
            'brief' => 'Brief',
            'deadline' => 'Deadline',
            'draft_url' => 'Link draft',
            'content_url' => 'Link konten',
            'published_at' => 'Tanggal tayang',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'platform_id' && $value !== null => Platform::query()->whereKey($value)->value('name'),
            $attribute === 'content_format_id' && $value !== null => ContentFormat::query()->whereKey($value)->value('name'),
            in_array($attribute, ['deadline', 'published_at'], true) && is_string($value) && $value !== '' => CarbonImmutable::parse($value)->locale('id')->translatedFormat('j M Y'),
            default => null,
        };
    }
}
