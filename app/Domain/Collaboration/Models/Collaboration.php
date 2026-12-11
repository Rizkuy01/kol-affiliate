<?php

namespace App\Domain\Collaboration\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\CollaborationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Collaboration: kesepakatan kerja sama dengan satu talent (SRS §4.5).
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference_no
 * @property int $talent_id
 * @property int|null $campaign_id
 * @property CollaborationType $type
 * @property CarbonImmutable|null $agreement_date
 * @property int $pic_user_id
 * @property CollaborationStatus $status
 * @property CollaborationStatus|null $status_before_hold
 * @property string|null $internal_notes
 * @property string|null $notes_for_talent
 * @property string|null $completion_exception_note
 */
#[UseFactory(CollaborationFactory::class)]
class Collaboration extends Model
{
    /** @use HasFactory<CollaborationFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity, SoftDeletes;

    /**
     * `reference_no` dan status diisi lewat action, bukan dari input form.
     *
     * @var list<string>
     */
    protected $fillable = ['talent_id', 'campaign_id', 'type', 'agreement_date', 'pic_user_id', 'internal_notes', 'notes_for_talent'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * Catatan internal tidak pernah dikirim ke portal talent (BR-TAL-09).
     *
     * @var list<string>
     */
    protected $hidden = ['internal_notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CollaborationType::class,
            'agreement_date' => 'immutable_date',
            'status' => CollaborationStatus::class,
            'status_before_hold' => CollaborationStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Talent, $this>
     */
    public function talent(): BelongsTo
    {
        return $this->belongsTo(Talent::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * @return HasMany<ProductAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(ProductAllocation::class)->orderBy('id');
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest('id');
    }

    /**
     * Deliverable konten, urut deadline terdekat (FR-CNT-01).
     *
     * @return HasMany<Deliverable, $this>
     */
    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class)->orderBy('deadline')->orderBy('id');
    }

    /**
     * Pengajuan pembayaran, terbaru dulu (FR-PAY-01).
     *
     * @return HasMany<PaymentRequest, $this>
     */
    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class)->latest('id');
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    /**
     * @return list<CollaborationStatus>
     */
    public function nextStatuses(): array
    {
        return $this->status->nextStatuses($this->status_before_hold);
    }

    /**
     * Collaboration yang boleh dilihat pengguna. Finance hanya melihat collaboration
     * yang memiliki pengajuan pembayaran (SRS Lampiran A, catatan 2).
     *
     * @param  Builder<Collaboration>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (self::isLimitedToPayments($user)) {
            $query->whereHas('paymentRequests');
        }
    }

    /**
     * Kerja sama berjalan (Disepakati/Berjalan) yang masih punya alokasi produk belum
     * dikirim penuh; pengiriman Dibatalkan tidak dihitung (BR-DASH-02).
     *
     * @param  Builder<Collaboration>  $query
     */
    public function scopeWithUnshippedAllocations(Builder $query): void
    {
        $query->whereIn('status', [CollaborationStatus::Agreed->value, CollaborationStatus::InProgress->value])
            ->whereHas('allocations', fn (Builder $a) => $a->whereRaw(
                'product_allocations.quantity > (select coalesce(sum(si.quantity), 0) from shipment_items si'
                .' join shipments s on s.id = si.shipment_id'
                .' where si.product_allocation_id = product_allocations.id and s.status <> ?)',
                [ShipmentStatus::Cancelled->value],
            ));
    }

    public static function isLimitedToPayments(User $user): bool
    {
        return $user->hasRole(Role::Finance->value);
    }

    public function isVisibleTo(User $user): bool
    {
        return ! self::isLimitedToPayments($user) || $this->paymentRequests()->exists();
    }

    // --- Activity log (FR-LOG) ---

    public static function activityEntityLabel(): string
    {
        return 'Kerja sama';
    }

    protected function activityAttributes(): array
    {
        return [
            'reference_no', 'talent_id', 'campaign_id', 'type', 'agreement_date', 'pic_user_id', 'status',
            'internal_notes', 'notes_for_talent', 'completion_exception_note',
        ];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'reference_no' => 'Nomor referensi',
            'talent_id' => 'Talent',
            'campaign_id' => 'Campaign',
            'type' => 'Jenis',
            'agreement_date' => 'Tanggal kesepakatan',
            'pic_user_id' => 'PIC',
            'status' => 'Status',
            'internal_notes' => 'Catatan internal',
            'notes_for_talent' => 'Catatan untuk talent',
            'completion_exception_note' => 'Catatan pengecualian',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($attribute) {
            'status' => CollaborationStatus::tryFrom((string) $value)?->label(),
            'type' => CollaborationType::tryFrom((string) $value)?->label(),
            'talent_id' => Talent::withTrashed()->whereKey($value)->value('name'),
            'campaign_id' => Campaign::withTrashed()->whereKey($value)->value('name'),
            'pic_user_id' => User::query()->whereKey($value)->value('name'),
            'agreement_date' => CarbonImmutable::parse((string) $value)->translatedFormat('d M Y'),
            default => null,
        };
    }
}
