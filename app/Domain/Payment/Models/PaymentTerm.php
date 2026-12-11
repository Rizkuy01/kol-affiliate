<?php

namespace App\Domain\Payment\Models;

use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Models\Attachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Termin pembayaran (SRS §4.9). Perubahan termin dicatat di riwayat pengajuannya
 * oleh action (bukan event model), agar satu simpan = satu entri riwayat.
 *
 * @property int $id
 * @property string $ulid
 * @property int $payment_request_id
 * @property int $sequence
 * @property string $name
 * @property string $amount
 * @property CarbonImmutable|null $due_date
 * @property PaymentTermStatus $status
 * @property CarbonImmutable|null $paid_at
 * @property string|null $payment_reference
 * @property int|null $marked_paid_by
 * @property CarbonImmutable|null $marked_paid_at
 */
class PaymentTerm extends Model
{
    use HasPublicUlid;

    /**
     * @var list<string>
     */
    protected $fillable = ['sequence', 'name', 'amount', 'due_date'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'immutable_date',
            'status' => PaymentTermStatus::class,
            'paid_at' => 'immutable_date',
            'marked_paid_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<PaymentRequest, $this>
     */
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class)->withTrashed();
    }

    /**
     * Bukti transfer.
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
    public function markedPaidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_paid_by');
    }

    /** Lewat jatuh tempo: belum dibayar dan jatuh tempo sebelum hari ini (WIB). */
    public function isOverdue(): bool
    {
        return $this->status === PaymentTermStatus::Unpaid
            && $this->due_date !== null
            && $this->due_date->toDateString() < PaymentRequest::today()->toDateString();
    }

    /** Selisih hari ke jatuh tempo (negatif = lewat); null bila sudah dibayar atau tanpa jatuh tempo. */
    public function daysToDue(): ?int
    {
        if ($this->status === PaymentTermStatus::Paid || $this->due_date === null) {
            return null;
        }

        return (int) PaymentRequest::today()->diffInDays(CarbonImmutable::parse($this->due_date->toDateString(), PaymentRequest::TIMEZONE), false);
    }
}
