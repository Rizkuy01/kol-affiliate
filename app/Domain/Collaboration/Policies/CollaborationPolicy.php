<?php

namespace App\Domain\Collaboration\Policies;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Models\User;

/**
 * Akses collaboration (SRS Lampiran A): semua role internal melihat (Finance
 * terbatas pada yang memiliki pengajuan pembayaran), hanya Admin mengelola.
 */
class CollaborationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('collaborations.view');
    }

    public function view(User $user, Collaboration $collaboration): bool
    {
        return $user->can('collaborations.view') && $collaboration->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can('collaborations.manage');
    }

    /** Collaboration yang selesai atau dibatalkan tidak diubah lagi. */
    public function update(User $user, Collaboration $collaboration): bool
    {
        return $user->can('collaborations.manage') && ! $collaboration->trashed() && ! $collaboration->status->isFinal();
    }

    public function changeStatus(User $user, Collaboration $collaboration): bool
    {
        return $this->update($user, $collaboration);
    }

    /** Alokasi produk (FR-PRD-02) dikunci bersama collaboration yang sudah selesai/dibatalkan. */
    public function manageProducts(User $user, Collaboration $collaboration): bool
    {
        return $this->update($user, $collaboration);
    }

    /** Dokumen kesepakatan tetap dapat dilengkapi setelah collaboration selesai (FR-COL-05). */
    public function manageDocuments(User $user, Collaboration $collaboration): bool
    {
        return $user->can('collaborations.manage') && ! $collaboration->trashed();
    }

    /**
     * Hanya Draft atau Dibatalkan yang dapat dihapus (soft delete, BRL-14).
     */
    public function delete(User $user, Collaboration $collaboration): bool
    {
        return $user->can('collaborations.manage')
            && ! $collaboration->trashed()
            && in_array($collaboration->status, [CollaborationStatus::Draft, CollaborationStatus::Cancelled], true);
    }

    public function viewActivity(User $user, Collaboration $collaboration): bool
    {
        return $user->can('activity_log.view') && $this->view($user, $collaboration);
    }
}
