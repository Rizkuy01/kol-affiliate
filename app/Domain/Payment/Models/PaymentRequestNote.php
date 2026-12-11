<?php

namespace App\Domain\Payment\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan Finance pada pengajuan, mis. "invoice belum ada" (FR-PAY-10).
 *
 * @property int $id
 * @property int $payment_request_id
 * @property int|null $author_id
 * @property string $body
 * @property CarbonImmutable|null $created_at
 */
class PaymentRequestNote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['author_id', 'body'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
