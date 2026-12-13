<?php

namespace App\Domain\Shipment\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Settings;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Pengiriman produk untuk satu collaboration (SRS §4.7, FR-SHP-01..09).
 * Alamat disimpan sebagai snapshot; status diubah lewat ChangeShipmentStatus.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference_no
 * @property int $collaboration_id
 * @property int $courier_id
 * @property int|null $talent_address_id
 * @property string|null $awb_number
 * @property string $recipient_name
 * @property string $recipient_phone
 * @property string $address_text
 * @property CarbonImmutable|null $shipped_at
 * @property CarbonImmutable|null $estimated_arrival
 * @property CarbonImmutable|null $received_at
 * @property ShipmentStatus $status
 * @property CarbonImmutable $last_status_changed_at
 * @property int|null $created_by
 */
#[UseFactory(ShipmentFactory::class)]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity;

    /**
     * Status, nomor referensi, dan pembuat diisi lewat action.
     *
     * @var list<string>
     */
    protected $fillable = [
        'courier_id', 'talent_address_id', 'awb_number', 'recipient_name', 'recipient_phone', 'address_text',
        'shipped_at', 'estimated_arrival', 'received_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'shipped_at' => 'immutable_date',
            'estimated_arrival' => 'immutable_date',
            'received_at' => 'immutable_date',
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
     * @return BelongsTo<Courier, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ShipmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<ShipmentStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ShipmentStatusHistory::class)->latest('changed_at')->latest('id');
    }

    /**
     * @return HasMany<ShipmentNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ShipmentNote::class)->latest('id');
    }

    /**
     * @return HasMany<ShipmentTrackingEvent, $this>
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->latest('occurred_at');
    }

    /**
     * @return HasMany<ReceiptConfirmation, $this>
     */
    public function receiptConfirmations(): HasMany
    {
        return $this->hasMany(ReceiptConfirmation::class)->latest('id');
    }

    /**
     * Konfirmasi terakhir dari talent, apa pun statusnya.
     *
     * @return HasOne<ReceiptConfirmation, $this>
     */
    public function latestReceiptConfirmation(): HasOne
    {
        return $this->hasOne(ReceiptConfirmation::class)->latestOfMany();
    }

    /**
     * Konfirmasi dari talent yang belum diverifikasi (paling banyak satu).
     *
     * @return HasOne<ReceiptConfirmation, $this>
     */
    public function pendingReceiptConfirmation(): HasOne
    {
        return $this->hasOne(ReceiptConfirmation::class)->where('status', ReceiptConfirmation::STATUS_PENDING);
    }

    /**
     * Bukti terima (FR-SHP-06).
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    /** Batas hari tanpa perubahan status sebelum ditandai Macet (Pengaturan → Sistem). */
    public static function stuckAfterDays(): int
    {
        return Settings::int(SettingKey::ShipmentStuckDays);
    }

    public static function stuckThreshold(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(self::stuckAfterDays());
    }

    /** Macet: masih dalam pengiriman dan statusnya tidak berubah lebih dari N hari (FR-SHP-08). */
    public function isStuck(): bool
    {
        return $this->status->canBeStuck() && $this->last_status_changed_at->lt(self::stuckThreshold());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeStuck(Builder $query): void
    {
        $query->whereIn('status', array_map(fn (ShipmentStatus $s) => $s->value, array_filter(ShipmentStatus::cases(), fn (ShipmentStatus $s) => $s->canBeStuck())))
            ->where('last_status_changed_at', '<', self::stuckThreshold());
    }

    /**
     * Pengiriman bermasalah: macet, Gagal kirim, atau Dikembalikan (BR-DASH-02).
     *
     * @param  Builder<Shipment>  $query
     */
    public function scopeProblem(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $stuck) => $stuck->stuck())
            ->orWhereIn('status', [ShipmentStatus::Failed->value, ShipmentStatus::Returned->value]));
    }

    public function stuckDays(): ?int
    {
        return $this->isStuck() ? (int) $this->last_status_changed_at->diffInDays(CarbonImmutable::now()) : null;
    }

    public function trackingUrl(): ?string
    {
        return $this->awb_number ? $this->courier?->trackingUrl($this->awb_number) : null;
    }

    // --- Activity log (FR-LOG): perubahan data tercatat di riwayat pengiriman ---

    public static function activityEntityLabel(): string
    {
        return 'Pengiriman';
    }

    public function activityDisplayName(): ?string
    {
        return $this->reference_no;
    }

    protected function activityAttributes(): array
    {
        return [
            'courier_id', 'awb_number', 'recipient_name', 'recipient_phone', 'address_text',
            'shipped_at', 'estimated_arrival', 'received_at',
        ];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'courier_id' => 'Ekspedisi',
            'awb_number' => 'Nomor resi',
            'recipient_name' => 'Nama penerima',
            'recipient_phone' => 'Telepon penerima',
            'address_text' => 'Alamat',
            'shipped_at' => 'Tanggal kirim',
            'estimated_arrival' => 'Estimasi tiba',
            'received_at' => 'Tanggal diterima',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'courier_id' && $value !== null => Courier::query()->whereKey($value)->value('name'),
            in_array($attribute, ['shipped_at', 'estimated_arrival', 'received_at'], true) && is_string($value) && $value !== '' => CarbonImmutable::parse($value)->locale('id')->translatedFormat('j M Y'),
            default => null,
        };
    }
}
