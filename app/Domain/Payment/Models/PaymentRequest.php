<?php

namespace App\Domain\Payment\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Models\Attachment;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentRequestFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan pembayaran untuk satu collaboration (SRS §4.9, FR-PAY-01..12).
 * Total dan status tidak diisi dari form: total = jumlah termin, status dihitung
 * dari termin lewat RecalculatePaymentRequestStatus.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference_no
 * @property int $collaboration_id
 * @property int $payment_type_id
 * @property string $total_amount
 * @property string $reason
 * @property string $recipient_name
 * @property string|null $bank_name
 * @property string|null $bank_account_number
 * @property string|null $bank_account_holder
 * @property PaymentRequestStatus $status
 * @property string|null $cancelled_reason
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 */
#[UseFactory(PaymentRequestFactory::class)]
class PaymentRequest extends Model
{
    /** @use HasFactory<PaymentRequestFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity, SoftDeletes;

    /** Tanggal "hari ini" untuk jatuh tempo mengikuti WIB. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Atribut rekening: hanya untuk permission `payments.view_bank` (BRL-17). */
    public const BANK_ATTRIBUTES = ['bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * Nomor referensi, total, dan status diisi lewat action.
     *
     * @var list<string>
     */
    protected $fillable = ['payment_type_id', 'reason', 'recipient_name', 'bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @var list<string>
     */
    protected $hidden = ['bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'bank_account_number' => 'encrypted',
            'bank_account_holder' => 'encrypted',
            'status' => PaymentRequestStatus::class,
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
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
     * @return BelongsTo<PaymentType, $this>
     */
    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    /**
     * @return HasMany<PaymentTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(PaymentTerm::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<PaymentRequestNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(PaymentRequestNote::class)->latest('id');
    }

    /**
     * Dokumen pendukung (invoice, kontrak, bukti konten, lainnya).
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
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
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    public function hasPaidTerm(): bool
    {
        return $this->relationLoaded('terms')
            ? $this->terms->contains(fn (PaymentTerm $term) => $term->status === PaymentTermStatus::Paid)
            : $this->terms()->where('status', PaymentTermStatus::Paid->value)->exists();
    }

    /** Admin hanya boleh mengubah/membatalkan selama belum ada termin Paid (BRL-10). */
    public function isEditable(): bool
    {
        return $this->status !== PaymentRequestStatus::Cancelled && ! $this->hasPaidTerm();
    }

    /** Nomor rekening tersamar untuk role tanpa `payments.view_bank`, mis. "•••• 1234". */
    public function maskedAccountNumber(): ?string
    {
        return self::maskNumber($this->bank_account_number);
    }

    public static function maskNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        return $digits === '' ? null : '•••• '.substr($digits, -4);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', PaymentRequestStatus::openValues());
    }

    /**
     * Pengajuan belum lunas yang catatan terakhirnya ditulis Finance, artinya menunggu
     * tanggapan Admin (BR-DASH-02). Keluar dari daftar setelah Admin membalas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAwaitingFinanceNoteReply(Builder $query): void
    {
        $query->open()->whereIn(
            DB::raw('(select n.author_id from payment_request_notes n where n.payment_request_id = payment_requests.id order by n.id desc limit 1)'),
            User::query()->role(Role::Finance->value)->select('users.id'),
        );
    }

    /**
     * Pengajuan dari collaboration yang masih ada (bukan yang dihapus).
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->whereHas('collaboration');
    }

    // --- Activity log (FR-LOG) ---

    public static function activityEntityLabel(): string
    {
        return 'Pengajuan pembayaran';
    }

    public function activityDisplayName(): ?string
    {
        return $this->reference_no;
    }

    protected function activityAttributes(): array
    {
        return ['reference_no', 'payment_type_id', 'total_amount', 'reason', 'recipient_name', 'status', 'cancelled_reason'];
    }

    /** Nilai rekening tidak pernah dicatat; log hanya menyebut "Data rekening" (FR-LOG-03). */
    protected function sensitiveActivityAttributes(): array
    {
        return array_fill_keys(self::BANK_ATTRIBUTES, 'Data rekening');
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'reference_no' => 'Nomor referensi',
            'payment_type_id' => 'Jenis pembayaran',
            'total_amount' => 'Total',
            'reason' => 'Alasan',
            'recipient_name' => 'Nama penerima',
            'status' => 'Status',
            'cancelled_reason' => 'Alasan pembatalan',
            'terms' => 'Termin',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($attribute) {
            'status' => PaymentRequestStatus::tryFrom((string) $value)?->label(),
            'payment_type_id' => PaymentType::query()->whereKey($value)->value('name'),
            'total_amount' => 'Rp'.number_format((float) $value, 0, ',', '.'),
            default => null,
        };
    }
}
