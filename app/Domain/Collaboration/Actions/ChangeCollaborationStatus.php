<?php

namespace App\Domain\Collaboration\Actions;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Collaboration\Support\CompletionBlockers;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status collaboration sesuai transisi FR-COL-06. Perubahan tercatat di
 * Riwayat lewat activity log model.
 */
class ChangeCollaborationStatus
{
    public function __construct(private readonly CompletionBlockers $blockers) {}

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

        $collaboration->status = $status;
        $collaboration->save();

        return $collaboration;
    }
}
