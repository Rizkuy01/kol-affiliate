<?php

namespace App\Domain\Collaboration\Actions;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Collaboration\Support\CompletionBlockers;
use App\Domain\Notification\Notifications\CollaborationStarted;
use App\Domain\Notification\Support\Notifier;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status collaboration sesuai transisi FR-COL-06. Perubahan tercatat di
 * Riwayat lewat activity log model.
 */
class ChangeCollaborationStatus
{
    public function __construct(
        private readonly CompletionBlockers $blockers,
        private readonly Notifier $notifier,
    ) {}

    public function handle(Collaboration $collaboration, CollaborationStatus $status, ?string $exceptionNote = null): Collaboration
    {
        if (! in_array($status, $collaboration->nextStatuses(), true)) {
            throw ValidationException::withMessages([
                'status' => "Status {$collaboration->status->label()} tidak dapat diubah menjadi {$status->label()}.",
            ]);
        }

        if ($status === CollaborationStatus::Completed) {
            $blockers = $this->blockers->for($collaboration);

            // FR-COL-07: penutupan dengan kewajiban yang belum tuntas butuh catatan pengecualian.
            if ($blockers !== [] && blank($exceptionNote)) {
                throw ValidationException::withMessages([
                    'completion_exception_note' => 'Masih ada kewajiban yang belum tuntas. Isi catatan pengecualian untuk tetap menutup kerja sama.',
                ]);
            }

            $collaboration->completion_exception_note = $blockers !== [] ? $exceptionNote : null;
        }

        if ($status === CollaborationStatus::OnHold) {
            $collaboration->status_before_hold = $collaboration->status;
        } elseif ($collaboration->status === CollaborationStatus::OnHold) {
            $collaboration->status_before_hold = null;
        }

        $wasDraft = $collaboration->status === CollaborationStatus::Draft;
        $collaboration->status = $status;
        $collaboration->save();

        // N-10: kerja sama baru terlihat di portal talent begitu keluar dari Draft.
        if ($wasDraft && $status !== CollaborationStatus::Draft) {
            $this->notifier->send(Notifier::talentOf($collaboration), new CollaborationStarted($collaboration));
        }

        return $collaboration;
    }
}
