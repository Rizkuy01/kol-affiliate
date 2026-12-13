<?php

namespace App\Domain\Content\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\Notification\Notifications\DeliverableRevisionRequested;
use App\Domain\Notification\Support\Notifier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status konten (FR-CNT-02..04).
 *
 * - "Perlu revisi" wajib catatan untuk talent; catatannya juga disimpan sebagai catatan "Untuk talent".
 * - "Menunggu review" dapat disertai link draft.
 * - "Tayang" wajib link konten dan tanggal tayang, lalu langsung ditandai terverifikasi.
 * - Status final hanya dapat dikoreksi dengan alasan.
 * - Setiap perubahan tercatat di riwayat status dan riwayat perubahan.
 * - Kiriman talent yang masih menunggu ikut diselesaikan sesuai status tujuannya.
 */
class ChangeDeliverableStatus
{
    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{note?: string|null, draft_url?: string|null, content_url?: string|null, published_at?: string|null}  $data
     */
    public function handle(Deliverable $deliverable, DeliverableStatus $to, array $data, ?User $user): Deliverable
    {
        $from = $deliverable->status;
        $note = SaveDeliverable::clean(isset($data['note']) ? (string) $data['note'] : null);

        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages(['status' => "Status tidak dapat diubah dari {$from->label()} ke {$to->label()}."]);
        }

        $correction = $from->isFinal();
        if ($correction && $note === null) {
            throw ValidationException::withMessages(['note' => 'Alasan koreksi wajib diisi karena status sebelumnya sudah final.']);
        }

        if ($to->requiresTalentNote() && $note === null) {
            throw ValidationException::withMessages(['note' => 'Catatan revisi untuk talent wajib diisi.']);
        }

        $contentUrl = null;
        $publishedAt = null;
        if ($to->requiresContentUrl()) {
            $contentUrl = SaveDeliverable::clean($data['content_url'] ?? null) ?? $deliverable->content_url;
            if ($contentUrl === null) {
                throw ValidationException::withMessages(['content_url' => 'Link konten wajib diisi.']);
            }
            if (empty($data['published_at'])) {
                throw ValidationException::withMessages(['published_at' => 'Tanggal tayang wajib diisi.']);
            }
            $publishedAt = CarbonImmutable::parse($data['published_at'])->startOfDay();
        }

        return DB::transaction(function () use ($deliverable, $from, $to, $note, $correction, $contentUrl, $publishedAt, $data, $user) {
            $now = CarbonImmutable::now();

            $draftUrl = SaveDeliverable::clean($data['draft_url'] ?? null);
            if ($to === DeliverableStatus::InReview && $draftUrl !== null) {
                $deliverable->draft_url = $draftUrl;
            }

            if ($to === DeliverableStatus::Published) {
                $deliverable->content_url = $contentUrl;
                $deliverable->published_at = $publishedAt;
                $deliverable->verified_at = $now;
                $deliverable->verified_by = $user?->id;
            } elseif ($from === DeliverableStatus::Published) {
                // Koreksi dari Tayang: konten dianggap belum tayang; link tetap disimpan sebagai acuan.
                $deliverable->published_at = null;
                $deliverable->verified_at = null;
                $deliverable->verified_by = null;
            }

            $deliverable->status = $to;
            $deliverable->last_status_changed_at = $now;
            $deliverable->save();

            $deliverable->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'is_correction' => $correction,
                'changed_by' => $user?->id,
                'changed_at' => $now,
            ]);

            if ($to->requiresTalentNote() && $note !== null) {
                $deliverable->notes()->create([
                    'visibility' => DeliverableNote::VISIBILITY_TALENT,
                    'body' => $note,
                    'created_by' => $user?->id,
                ]);
            }

            $this->resolvePendingSubmissions($deliverable, $to, $note, $user, $now);

            $verb = $correction ? 'dikoreksi' : 'diubah';
            $this->recorder->action($deliverable, 'status_changed', "Status {$verb}: {$from->label()} → {$to->label()}".($note ? ". Catatan: {$note}" : ''));

            if ($to === DeliverableStatus::RevisionRequired) {
                $this->notifier->send(Notifier::talentOf($deliverable->collaboration), new DeliverableRevisionRequested($deliverable, $note), $user);
            }

            return $deliverable;
        });
    }

    /**
     * Draft dianggap diterima bila konten disetujui/tayang dan ditolak bila dikembalikan ke talent;
     * link tayang diterima hanya bila konten menjadi Tayang.
     */
    private function resolvePendingSubmissions(Deliverable $deliverable, DeliverableStatus $to, ?string $note, ?User $user, CarbonImmutable $now): void
    {
        $returned = [DeliverableStatus::NotStarted, DeliverableStatus::InProgress, DeliverableStatus::RevisionRequired, DeliverableStatus::Cancelled];

        foreach ($deliverable->submissions()->where('status', ContentSubmission::STATUS_PENDING)->get() as $submission) {
            $accepted = $submission->isFinal()
                ? $to === DeliverableStatus::Published
                : in_array($to, [DeliverableStatus::Approved, DeliverableStatus::Scheduled, DeliverableStatus::Published], true);
            $rejected = ! $accepted && (in_array($to, $returned, true) || ($submission->isFinal() && $to === DeliverableStatus::InReview));

            if (! $accepted && ! $rejected) {
                continue;
            }

            $submission->fill([
                'status' => $accepted ? ContentSubmission::STATUS_ACCEPTED : ContentSubmission::STATUS_REJECTED,
                'reviewed_by' => $user?->id,
                'reviewed_at' => $now,
                'review_note' => $accepted ? null : $note,
            ])->save();
        }
    }
}
