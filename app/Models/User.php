<?php

namespace App\Models;

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\Shared\Concerns\HasPublicUlid;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Domain\User\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUlid, HasRoles, LogsBusinessActivity, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * Sama dengan default kolom, agar nilai lama di activity log tidak kosong.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'privacy_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public static function activityEntityLabel(): string
    {
        return 'Pengguna';
    }

    /**
     * Password, token, dan waktu login tidak dicatat sebagai perubahan data.
     *
     * @return list<string>
     */
    protected function activityAttributes(): array
    {
        return ['name', 'email', 'is_active'];
    }

    public static function activityAttributeLabels(): array
    {
        return ['name' => 'Nama', 'email' => 'Email', 'is_active' => 'Aktif', 'role' => 'Role'];
    }

    public static function activityValueLabel(string $attribute, mixed $value): ?string
    {
        return $attribute === 'role' && is_string($value) ? Role::tryFrom($value)?->label() : null;
    }

    /**
     * Email disimpan huruf kecil agar unik secara case-insensitive (SRS §4.2).
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => Str::lower(trim($value)));
    }

    /**
     * Role tunggal milik user, atau null jika belum ditetapkan.
     */
    public function role(): ?Role
    {
        $name = $this->getRoleNames()->first();

        return $name ? Role::tryFrom($name) : null;
    }

    public function isInternal(): bool
    {
        return $this->role()?->isInternal() ?? false;
    }

    public function isTalent(): bool
    {
        return $this->role() === Role::Talent;
    }

    /**
     * Data talent yang ditautkan ke akun portal ini (`talents.user_id`).
     *
     * @return HasOne<Talent, $this>
     */
    public function talent(): HasOne
    {
        return $this->hasOne(Talent::class);
    }

    /**
     * Halaman awal setelah login, sesuai role (SRS §3.3).
     */
    public function homeUrl(): string
    {
        return $this->isTalent() ? route('portal.home', absolute: false) : route('internal.dashboard', absolute: false);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeInternal(Builder $query): void
    {
        $query->whereHas('roles', fn (Builder $q) => $q->whereIn('name', array_map(fn (Role $r) => $r->value, Role::internal())));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
