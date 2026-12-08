<?php

namespace App\Domain\Campaign\Policies;

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Models\User;

/**
 * Akses campaign (SRS Lampiran A): semua role internal melihat, Admin mengelola.
 */
class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return $user->can('campaigns.manage');
    }

    /** Campaign yang sudah selesai atau dibatalkan tidak diubah lagi. */
    public function update(User $user, Campaign $campaign): bool
    {
        return $user->can('campaigns.manage') && ! $campaign->trashed() && ! $campaign->status->isFinal();
    }

    public function changeStatus(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }

    /**
     * Hanya campaign Draft atau Dibatalkan yang dapat dihapus (soft delete, BRL-14).
     * Campaign yang berjalan atau selesai tetap tersimpan sebagai riwayat.
     */
    public function delete(User $user, Campaign $campaign): bool
    {
        return $user->can('campaigns.manage')
            && ! $campaign->trashed()
            && in_array($campaign->status, [CampaignStatus::Draft, CampaignStatus::Cancelled], true);
    }

    public function viewActivity(User $user, Campaign $campaign): bool
    {
        return $user->can('activity_log.view');
    }
}
