<?php

namespace App\Domain\Campaign\Actions;

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status campaign sesuai transisi FR-CMP-02. Perubahan tercatat di
 * Riwayat lewat activity log model.
 */
class ChangeCampaignStatus
{
    public function handle(Campaign $campaign, CampaignStatus $status): Campaign
    {
        if (! $campaign->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Status {$campaign->status->label()} tidak dapat diubah menjadi {$status->label()}.",
            ]);
        }

        $campaign->status = $status;
        $campaign->save();

        return $campaign;
    }
}
