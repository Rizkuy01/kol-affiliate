<?php

namespace App\Domain\Content\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Notification\Notifications\ContentSubmissionRejected;
use App\Domain\Notification\Support\Notifier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tim memeriksa kiriman talent.
 *
 * - Draft: terima = Disetujui; tolak = Perlu revisi (catatan wajib, talent menerima N-12).
 * - Link tayang: terima = Tayang memakai link dan tanggal dari talent; tolak = status tetap,
 *   alasan wajib, talent menerima N-15 dan dapat mengirim ulang.
 */
class ReviewContentSubmission
{
    public function __construct(
        private readonly ChangeDeliverableStatus $changeStatus,
        private readonly ActivityRecorder $recorder,
        private readonly Notifier $notifier,
    ) {}

    public function accept(Deliverable $deliverable, ContentSubmission $submission, User $user): void
    {
        $this->assertPending($deliverable, $submission);

        if ($submission->isFinal()) {
            // ChangeDeliverableStatus menandai kiriman ini diterima.
            $this->changeStatus->handle($deliverable, DeliverableStatus::Published, [
                'content_url' => $submission->url,
                'published_at' => $submission->published_at?->toDateString(),
            ], $user);

            return;
        }

        if ($deliverable->status !== DeliverableStatus::InReview) {
            throw ValidationException::withMessages(['submission' => "Status konten sudah {$deliverable->status->label()}. Ubah status secara manual."]);
        }
        $this->changeStatus->handle($deliverable, DeliverableStatus::Approved, [], $user);
    }

    public function reject(Deliverable $deliverable, ContentSubmission $submission, string $reason, User $user): void
    {
        $this->assertPending($deliverable, $submission);

        if (! $submission->isFinal()) {
            // Draft ditolak = minta revisi: catatan untuk talent dan N-12 dikirim ChangeDeliverableStatus.
            $this->changeStatus->handle($deliverable, DeliverableStatus::RevisionRequired, ['note' => $reason], $user);

            return;
        }

        DB::transaction(function () use ($deliverable, $submission, $reason, $user) {
            $submission->fill([
                'status' => ContentSubmission::STATUS_REJECTED,
                'reviewed_by' => $user->id,
                'reviewed_at' => CarbonImmutable::now(),
                'review_note' => $reason,
            ])->save();

            $this->recorder->action($deliverable, 'submission_rejected', "Link konten tayang dari talent ditolak. Alasan: {$reason}");
            $this->notifier->send(Notifier::talentOf($deliverable->collaboration), new ContentSubmissionRejected($deliverable, $reason), $user);
        });
    }

    private function assertPending(Deliverable $deliverable, ContentSubmission $submission): void
    {
        if ($submission->deliverable_id !== $deliverable->id || ! $submission->isPending()) {
            throw ValidationException::withMessages(['submission' => 'Kiriman ini sudah diperiksa.']);
        }
    }
}
