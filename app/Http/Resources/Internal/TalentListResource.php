<?php

namespace App\Http\Resources\Internal;

use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentSocialAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Baris daftar talent (FR-TAL-01). Tanpa data sensitif dan catatan internal.
 *
 * @mixin Talent
 */
class TalentListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TalentSocialAccount|null $firstAccount */
        $firstAccount = $this->socialAccounts->first();

        return [
            'ulid' => $this->ulid,
            'name' => $this->name,
            'username' => $firstAccount ? '@'.$firstAccount->username : null,
            'type_label' => $this->type()?->label(),
            'platforms' => $this->socialAccounts->pluck('platform.name')->filter()->unique()->values(),
            'niches' => $this->niches->pluck('name'),
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'badge' => $this->status->badge()],
            'phone' => $this->phone,
            'email' => $this->email,
        ];
    }
}
