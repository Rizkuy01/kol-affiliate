<?php

namespace App\Domain\Talent\Models;

use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Settings;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Undangan aktivasi akun portal (SRS §4.2, FR-INV). Token hanya disimpan hash-nya.
 *
 * @property int $id
 * @property int $talent_id
 * @property string $email
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $revoked_at
 * @property int|null $sent_by
 * @property Carbon $created_at
 */
class TalentInvitation extends Model
{
    /** Masa berlaku tautan undangan (FR-INV-03), diatur di Pengaturan → Sistem. */
    public static function validHours(): int
    {
        return Settings::int(SettingKey::InvitationExpiryHours);
    }

    /**
     * @var list<string>
     */
    protected $fillable = ['email', 'token_hash', 'expires_at', 'sent_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return BelongsTo<Talent, $this>
     */
    public function talent(): BelongsTo
    {
        return $this->belongsTo(Talent::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->accepted_at && ! $this->revoked_at && ! $this->isExpired();
    }

    /**
     * Undangan yang belum dipakai dan belum dibatalkan.
     *
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('revoked_at');
    }
}
