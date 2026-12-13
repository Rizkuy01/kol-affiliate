<?php

namespace App\Domain\Payment\Policies;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Models\User;

/**
 * Akses pembayaran (SRS Lampiran A): Superadmin, Admin, Finance, dan Management melihat;
 * Admin dan Superadmin membuat/mengubah; hanya Finance menandai dibayar dan menulis catatan
 * (BRL-09); rekening hanya untuk Admin dan Finance (BRL-17).
 */
class PaymentRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, PaymentRequest $request): bool
    {
        return $user->can('payments.view') && ! $request->collaboration->trashed();
    }

    /** Pengajuan hanya untuk kerja sama yang sudah disepakati dan masih berjalan. */
    public function create(User $user, Collaboration $collaboration): bool
    {
        return $user->can('payments.create')
            && ! $collaboration->trashed()
            && in_array($collaboration->status, [CollaborationStatus::Agreed, CollaborationStatus::InProgress], true);
    }

    /** Ubah dan batal hanya selama belum ada termin dibayar (BRL-10). */
    public function update(User $user, PaymentRequest $request): bool
    {
        return $user->can('payments.create') && $this->view($user, $request) && $request->isEditable();
    }

    public function cancel(User $user, PaymentRequest $request): bool
    {
        return $this->update($user, $request);
    }

    public function viewBank(User $user): bool
    {
        return $user->can('payments.view_bank');
    }

    /** Hanya Finance; termin pada pengajuan yang dibatalkan tidak diproses lagi. */
    public function markPaid(User $user, PaymentRequest $request): bool
    {
        return $user->can('payments.mark_paid')
            && $this->view($user, $request)
            && $request->status !== PaymentRequestStatus::Cancelled;
    }

    public function revertPaid(User $user, PaymentRequest $request): bool
    {
        return $this->markPaid($user, $request);
    }

    public function addNote(User $user, PaymentRequest $request): bool
    {
        return $user->can('payments.add_note') && $this->view($user, $request);
    }

    /** Dokumen pendukung dikelola pembuat pengajuan selama pengajuan masih dapat diubah. */
    public function manageDocuments(User $user, PaymentRequest $request): bool
    {
        return $this->update($user, $request);
    }

    public function viewActivity(User $user, PaymentRequest $request): bool
    {
        return $user->can('activity_log.view') && $this->view($user, $request);
    }
}
