<?php

namespace App\Http\Resources\Internal;

use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentAddress;
use App\Domain\Talent\Models\TalentSocialAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detail talent untuk halaman detail dan form ubah (FR-TAL-05).
 * Data sensitif tidak ada di sini; lihat TalentSensitiveResource.
 *
 * @mixin Talent
 */
class TalentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $portal = $this->portalStatus();
        $invitation = $this->latestInvitation;

        return [
            'ulid' => $this->ulid,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_kol' => $this->is_kol,
            'is_affiliate' => $this->is_affiliate,
            'type_label' => $this->type()?->label(),
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'badge' => $this->status->badge()],
            'internal_notes' => $this->internal_notes,
            'niches' => $this->niches->map(fn ($niche) => ['id' => $niche->id, 'name' => $niche->name])->values(),
            'social_accounts' => $this->socialAccounts->map(fn (TalentSocialAccount $a) => [
                'id' => $a->id,
                'platform_id' => $a->platform_id,
                'platform_name' => $a->platform?->name,
                'username' => $a->username,
                'url' => $a->url,
                'followers' => $a->followers,
            ])->values(),
            'addresses' => $this->addresses->map(fn (TalentAddress $a) => [
                'id' => $a->id,
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'address_line' => $a->address_line,
                'city' => $a->city,
                'province' => $a->province,
                'postal_code' => $a->postal_code,
                'is_primary' => $a->is_primary,
            ])->values(),
            'portal' => [
                'status' => $portal->value,
                'label' => $portal->label(),
                'badge' => $portal->badge(),
                'user' => $this->user ? [
                    'email' => $this->user->email,
                    'is_active' => $this->user->is_active,
                    'last_login_at' => $this->user->last_login_at?->toIso8601String(),
                    'privacy_accepted_at' => $this->user->privacy_accepted_at?->toIso8601String(),
                ] : null,
                'invitation' => $invitation && ! $this->user ? [
                    'email' => $invitation->email,
                    'sent_at' => $invitation->created_at->toIso8601String(),
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                    'sent_by' => $invitation->sender?->name,
                ] : null,
            ],
            'anonymized' => $this->anonymized_at ? [
                'at' => $this->anonymized_at->toIso8601String(),
                'by' => $this->anonymizedBy?->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
