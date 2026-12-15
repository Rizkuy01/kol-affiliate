<?php

namespace App\Domain\Talent\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\Niche;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shared\Support\PhoneNumber;
use App\Domain\Talent\Enums\PortalAccountStatus;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Enums\TalentType;
use App\Models\User;
use Database\Factories\TalentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Talent: KOL, Affiliate, atau keduanya (SRS §4.3).
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $user_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property bool $is_kol
 * @property bool $is_affiliate
 * @property TalentStatus $status
 * @property string|null $npwp
 * @property string|null $bank_name
 * @property string|null $bank_account_number
 * @property string|null $bank_account_holder
 * @property string|null $internal_notes
 * @property Carbon|null $anonymized_at
 * @property int|null $anonymized_by
 */
#[UseFactory(TalentFactory::class)]
class Talent extends Model
{
    /** @use HasFactory<TalentFactory> */
    use HasFactory, HasPublicUlid, LogsBusinessActivity, SoftDeletes;

    /** Inflector menganggap "talent" tak terhitung, jadi nama tabel ditulis eksplisit. */
    protected $table = 'talents';

    /** Atribut terenkripsi (SRS §3.9); hanya untuk permission `talents.view_sensitive`. */
    public const SENSITIVE_ATTRIBUTES = ['npwp', 'bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name', 'email', 'phone', 'is_kol', 'is_affiliate', 'status', 'internal_notes',
        'npwp', 'bank_name', 'bank_account_number', 'bank_account_holder',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_kol' => false,
        'is_affiliate' => false,
        'status' => 'prospect',
    ];

    /**
     * Data sensitif tidak pernah ikut serialisasi tanpa sengaja.
     *
     * @var list<string>
     */
    protected $hidden = ['npwp', 'bank_account_number', 'bank_account_holder', 'internal_notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_kol' => 'boolean',
            'is_affiliate' => 'boolean',
            'status' => TalentStatus::class,
            'npwp' => 'encrypted',
            'bank_account_number' => 'encrypted',
            'bank_account_holder' => 'encrypted',
            'anonymized_at' => 'datetime',
        ];
    }

    /** FR-PDP-03: identitas talent sudah dihapus permanen. */
    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function anonymizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anonymized_by');
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => filled($value) ? Str::lower(trim($value)) : null);
    }

    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => PhoneNumber::normalize($value));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<TalentSocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(TalentSocialAccount::class)->orderBy('id');
    }

    /**
     * @return HasMany<TalentAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(TalentAddress::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Niche, $this>
     */
    public function niches(): BelongsToMany
    {
        return $this->belongsToMany(Niche::class, 'talent_niche')->orderBy('name');
    }

    /**
     * @return HasMany<Collaboration, $this>
     */
    public function collaborations(): HasMany
    {
        return $this->hasMany(Collaboration::class);
    }

    /**
     * Semua deliverable konten talent lintas kerja sama (tab Konten di detail talent).
     *
     * @return HasManyThrough<Deliverable, Collaboration, $this>
     */
    public function deliverables(): HasManyThrough
    {
        return $this->hasManyThrough(Deliverable::class, Collaboration::class);
    }

    /**
     * Semua pengajuan pembayaran talent lintas kerja sama.
     *
     * @return HasManyThrough<PaymentRequest, Collaboration, $this>
     */
    public function paymentRequests(): HasManyThrough
    {
        return $this->hasManyThrough(PaymentRequest::class, Collaboration::class);
    }

    /**
     * @return HasMany<TalentInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TalentInvitation::class);
    }

    /**
     * @return HasOne<TalentInvitation, $this>
     */
    public function latestInvitation(): HasOne
    {
        return $this->hasOne(TalentInvitation::class)->latestOfMany();
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function identityDocument(DocumentCategory $category): ?Attachment
    {
        return $this->attachments->where('category', $category)->sortByDesc('id')->first();
    }

    public function type(): ?TalentType
    {
        return TalentType::fromFlags($this->is_kol, $this->is_affiliate);
    }

    /**
     * FR-INV-08. Membutuhkan relasi `user` dan `latestInvitation`.
     */
    /**
     * Talent yang sudah diundang ke portal tetapi belum mengaktifkan akun
     * (undangan menunggu atau kedaluwarsa, belum dicabut).
     *
     * @param  Builder<Talent>  $query
     */
    public function scopePendingActivation(Builder $query): void
    {
        $query->whereNull('user_id')->whereHas('latestInvitation', fn (Builder $q) => $q->whereNull('revoked_at')->whereNull('accepted_at'));
    }

    public function portalStatus(): PortalAccountStatus
    {
        if ($this->user) {
            return $this->user->is_active ? PortalAccountStatus::Active : PortalAccountStatus::Inactive;
        }

        $invitation = $this->latestInvitation;

        if (! $invitation || $invitation->revoked_at || $invitation->accepted_at) {
            return PortalAccountStatus::NotInvited;
        }

        return $invitation->isExpired() ? PortalAccountStatus::Expired : PortalAccountStatus::Invited;
    }

    // --- Activity log (FR-LOG) ---

    public static function activityEntityLabel(): string
    {
        return 'Talent';
    }

    protected function activityAttributes(): array
    {
        return ['name', 'email', 'phone', 'is_kol', 'is_affiliate', 'status', 'internal_notes'];
    }

    protected function sensitiveActivityAttributes(): array
    {
        return [
            'npwp' => 'NPWP',
            'bank_name' => 'Data rekening',
            'bank_account_number' => 'Data rekening',
            'bank_account_holder' => 'Data rekening',
        ];
    }

    public static function activityAttributeLabels(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'phone' => 'Telepon',
            'is_kol' => 'KOL',
            'is_affiliate' => 'Affiliate',
            'status' => 'Status',
            'internal_notes' => 'Catatan internal',
            'niches' => 'Niche',
        ];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return match (true) {
            $attribute === 'status' && is_string($value) => TalentStatus::tryFrom($value)?->label(),
            $attribute === 'niches' && is_array($value) => $value === [] ? 'Tidak ada' : implode(', ', $value),
            default => null,
        };
    }
}
