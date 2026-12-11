<?php

namespace App\Domain\Content\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Notification\Notifications\ContentSubmitted;
use App\Domain\Notification\Support\Notifier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kiriman konten dari portal talent (FR-CNT-05, FR-PTL-07).
 *
 * - Draft: dari Belum mulai/Dikerjakan/Perlu revisi; konten langsung "Menunggu review"
 *   dengan link draft tersebut. Tim lalu menyetujui atau meminta revisi.
 * - Link tayang: dari Disetujui/Terjadwal (konten wajib disetujui dulu); status belum
 *   berubah sampai tim memverifikasinya.
 * - Hanya satu kiriman menunggu per konten.
 */
class SubmitContent
{
    public const DRAFT_FROM = [DeliverableStatus::NotStarted, DeliverableStatus::InProgress, DeliverableStatus::RevisionRequired];

    public const FINAL_FROM = [DeliverableStatus::Approved, DeliverableStatus::Scheduled];

    public function __construct(
        private readonly ChangeDeliverableStatus $changeStatus,
        private readonly ActivityRecorder $recorder,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{url: string, note?: string|null}  $data
     */
    public function draft(Deliverable $deliverable, array $data, User $user): ContentSubmission
    {
        if (! in_array($deliverable->status, self::DRAFT_FROM, true)) {
            throw ValidationException::withMessages(['url' => "Draft tidak dapat dikirim saat konten berstatus {$deliverable->status->label()}."]);
        }

        $note = SaveDeliverable::clean($data['note'] ?? null);

        return DB::transaction(function () use ($deliverable, $data, $note, $user) {
            $this->assertNoPending($deliverable);

            $this->changeStatus->handle($deliverable, DeliverableStatus::InReview, [
                'draft_url' => $data['url'],
                'note' => $note ? "Dikirim talent lewat portal. Catatan: {$note}" : 'Dikirim talent lewat portal',
            ], $user);

            return $this->store($deliverable, ContentSubmission::TYPE_DRAFT, $data['url'], null, $note, $user);
        });
    }

    /**
     * @param  array{url: string, published_at: string, note?: string|null}  $data
     */
    public function final(Deliverable $deliverable, array $data, User $user): ContentSubmission
    {
        if (! in_array($deliverable->status, self::FINAL_FROM, true)) {
            throw ValidationException::withMessages(['url' => 'Link konten tayang hanya dapat dikirim setelah draft disetujui.']);
        }

        $note = SaveDeliverable::clean($data['note'] ?? null);
        $publishedAt = CarbonImmutable::parse($data['published_at'])->startOfDay();

        return DB::transaction(function () use ($deliverable, $data, $note, $publishedAt, $user) {
            $this->assertNoPending($deliverable);

            $submission = $this->store($deliverable, ContentSubmission::TYPE_FINAL, $data['url'], $publishedAt, $note, $user);
            $this->recorder->action(
                $deliverable,
                'content_submitted',
                'Talent mengirim link konten tayang (tayang '.$publishedAt->translatedFormat('j M Y').'); menunggu verifikasi'.($note ? ". Catatan: {$note}" : ''),
                ['url' => $data['url']],
            );

            return $submission;
        });
    }

    private function assertNoPending(Deliverable $deliverable): void
    {
        // Kunci baris konten agar dua kiriman bersamaan tidak sama-sama lolos.
        Deliverable::query()->whereKey($deliverable->id)->lockForUpdate()->first();

        if ($deliverable->submissions()->where('status', ContentSubmission::STATUS_PENDING)->exists()) {
            throw ValidationException::withMessages(['url' => 'Kiriman sebelumnya masih menunggu dicek tim.']);
        }
    }

    private function store(Deliverable $deliverable, string $type, string $url, ?CarbonImmutable $publishedAt, ?string $note, User $user): ContentSubmission
    {
        $submission = $deliverable->submissions()->create([
            'type' => $type,
            'submitted_by' => $user->id,
            'url' => $url,
            'published_at' => $publishedAt,
            'note' => $note,
            'status' => ContentSubmission::STATUS_PENDING,
        ]);

        $this->notifier->send(Notifier::picOrAdmins($deliverable->collaboration), new ContentSubmitted($deliverable, $type), $user);

        return $submission;
    }
}
