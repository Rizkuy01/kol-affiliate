<?php

namespace App\Domain\Talent\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Shared\Support\SocialUsername;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Akun sosial media talent (BR-TAL-04). Lognya masuk ke Riwayat talent.
 *
 * @property int $id
 * @property int $talent_id
 * @property int $platform_id
 * @property string $username
 * @property string|null $url
 * @property int|null $followers
 */
class TalentSocialAccount extends Model
{
    use LogsBusinessActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['platform_id', 'username', 'url', 'followers'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['followers' => 'integer'];
    }

    protected function username(): Attribute
    {
        return Attribute::make(set: fn (string $value) => SocialUsername::normalize($value));
    }

    /**
     * @return BelongsTo<Talent, $this>
     */
    public function talent(): BelongsTo
    {
        return $this->belongsTo(Talent::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Platform, $this>
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public static function activityEntityLabel(): string
    {
        return 'Akun sosial';
    }

    public function activitySubject(): Model
    {
        return $this->talent;
    }

    public function activityDisplayName(): ?string
    {
        return trim(($this->platform?->name ?? '').' @'.$this->username);
    }

    protected function activityAttributes(): array
    {
        return ['platform.name', 'username', 'url', 'followers'];
    }

    public static function activityAttributeLabels(): array
    {
        return ['platform.name' => 'Platform', 'username' => 'Username', 'url' => 'URL', 'followers' => 'Followers'];
    }
}
