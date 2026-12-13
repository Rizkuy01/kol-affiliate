<?php

namespace App\Domain\Shipment\Policies;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shipment\Models\Shipment;
use App\Models\User;

/**
 * Akses pengiriman (SRS Lampiran A): Superadmin, Admin, dan Management melihat;
 * Admin dan Superadmin mengelola. Finance tidak memiliki akses pengiriman.
 */
class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('shipments.view');
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->can('shipments.view') && ! $shipment->collaboration->trashed();
    }

    /** Pengiriman baru hanya untuk kerja sama yang sudah disepakati dan masih berjalan. */
    public function create(User $user, Collaboration $collaboration): bool
    {
        return $user->can('shipments.manage')
            && ! $collaboration->trashed()
            && in_array($collaboration->status, [CollaborationStatus::Agreed, CollaborationStatus::InProgress], true);
    }

    /** Data pengiriman final (diterima, dikembalikan, dibatalkan) tidak diubah lagi; statusnya dapat dikoreksi. */
    public function update(User $user, Shipment $shipment): bool
    {
        return $this->manage($user, $shipment) && ! $shipment->status->isFinal();
    }

    /** Ubah status massal dari daftar pengiriman; tiap pengiriman tetap dicek lewat changeStatus. */
    public function bulkChangeStatus(User $user): bool
    {
        return $user->can('shipments.manage');
    }

    public function changeStatus(User $user, Shipment $shipment): bool
    {
        return $this->manage($user, $shipment);
    }

    /** Catatan kendala dan bukti terima dapat ditambahkan kapan saja (FR-SHP-06/07). */
    public function addNote(User $user, Shipment $shipment): bool
    {
        return $this->manage($user, $shipment);
    }

    public function manageProof(User $user, Shipment $shipment): bool
    {
        return $this->manage($user, $shipment);
    }

    public function viewActivity(User $user, Shipment $shipment): bool
    {
        return $user->can('activity_log.view') && $this->view($user, $shipment);
    }

    private function manage(User $user, Shipment $shipment): bool
    {
        return $user->can('shipments.manage') && ! $shipment->collaboration->trashed();
    }
}
