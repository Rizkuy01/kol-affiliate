<?php

namespace App\Domain\Setting\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu sumber error aplikasi beserta jumlah kejadiannya. Dicatat oleh ErrorRecorder.
 *
 * @property int $id
 * @property string $fingerprint
 * @property string $exception
 * @property string $message
 * @property string $file
 * @property int $line
 * @property string|null $method
 * @property string|null $url
 * @property int|null $user_id
 * @property string|null $trace
 * @property int $occurrences
 * @property CarbonImmutable $first_seen_at
 * @property CarbonImmutable $last_seen_at
 * @property CarbonImmutable|null $resolved_at
 * @property int|null $resolved_by
 */
class SystemError extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_seen_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    /** Kode yang ditampilkan ke pengguna di halaman error, mis. ERR-3F9A21C0. */
    public function reference(): string
    {
        return self::referenceFor($this->fingerprint);
    }

    public static function referenceFor(string $fingerprint): string
    {
        return 'ERR-'.strtoupper(substr($fingerprint, 0, 8));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUnresolved(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Dipangkas mingguan: yang sudah selesai lebih dari 30 hari, atau tidak muncul lagi 90 hari.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where(fn (Builder $q) => $q->where('resolved_at', '<', now()->subDays(30))->orWhere('last_seen_at', '<', now()->subDays(90)));
    }
}
