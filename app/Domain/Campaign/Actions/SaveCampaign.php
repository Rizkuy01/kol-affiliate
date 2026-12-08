<?php

namespace App\Domain\Campaign\Actions;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Shared\Support\ReferenceNumber;
use Illuminate\Support\Facades\DB;

/**
 * Membuat atau mengubah campaign (FR-CMP-01). Campaign baru berstatus Draft
 * dan mendapat kode CMP-YYYY-NNN.
 */
class SaveCampaign
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Campaign $campaign, array $data): Campaign
    {
        return DB::transaction(function () use ($campaign, $data) {
            $campaign->fill($data);

            if (! $campaign->exists) {
                $campaign->code = ReferenceNumber::next('CMP', 3);
            }

            $campaign->save();

            return $campaign;
        });
    }
}
