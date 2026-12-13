<?php

namespace App\Domain\Content\Policies;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Models\User;

/**
 * Akses konten (SRS Lampiran A): Superadmin, Admin, dan Management melihat;
 * Admin dan Superadmin mengelola. Finance tidak memiliki akses konten.
 */
class DeliverablePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('deliverables.view');
    }

    public function view(User $user, Deliverable $deliverable): bool
    {
        return $user->can('deliverables.view') && ! $deliverable->collaboration->trashed();
    }

    /** Deliverable baru hanya untuk kerja sama yang sudah disepakati dan masih berjalan. */
    public function create(User $user, Collaboration $collaboration): bool
    {
        return $user->can('deliverables.manage')
            && ! $collaboration->trashed()
            && in_array($collaboration->status, [CollaborationStatus::Agreed, CollaborationStatus::InProgress], true);
    }

    /** Konten yang dibatalkan tidak diubah lagi; aktifkan dulu lewat ubah status. */
    public function update(User $user, Deliverable $deliverable): bool
    {
        return $this->manage($user, $deliverable) && $deliverable->status !== DeliverableStatus::Cancelled;
    }

    /** Hanya yang belum mulai yang boleh dihapus; selebihnya dibatalkan agar riwayatnya tetap ada. */
    public function delete(User $user, Deliverable $deliverable): bool
    {
        return $this->manage($user, $deliverable) && $deliverable->status === DeliverableStatus::NotStarted;
    }

    public function changeStatus(User $user, Deliverable $deliverable): bool
    {
        return $this->manage($user, $deliverable);
    }

    /** Ubah status massal dari daftar konten; tiap konten tetap dicek lewat changeStatus. */
    public function bulkChangeStatus(User $user): bool
    {
        return $user->can('deliverables.manage');
    }

    public function addNote(User $user, Deliverable $deliverable): bool
    {
        return $this->manage($user, $deliverable);
    }

    public function viewActivity(User $user, Deliverable $deliverable): bool
    {
        return $user->can('activity_log.view') && $this->view($user, $deliverable);
    }

    private function manage(User $user, Deliverable $deliverable): bool
    {
        return $user->can('deliverables.manage') && ! $deliverable->collaboration->trashed();
    }
}
