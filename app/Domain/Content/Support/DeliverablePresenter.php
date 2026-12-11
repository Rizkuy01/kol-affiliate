<?php

namespace App\Domain\Content\Support;

use App\Domain\Content\Actions\SaveDeliverable;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Platform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Bentuk data konten untuk halaman Inertia (daftar, tab kerja sama, tab talent, detail, dan form).
 */
class DeliverablePresenter
{
    /**
     * Relasi yang perlu dimuat sebelum summary().
     *
     * @var list<string>
     */
    public const SUMMARY_RELATIONS = ['platform', 'contentFormat', 'collaboration.talent', 'collaboration.pic', 'collaboration.campaign', 'pendingSubmission'];

    /**
     * @return array<string, mixed>
     */
    public static function summary(Deliverable $deliverable): array
    {
        $collaboration = $deliverable->collaboration;

        return [
            'ulid' => $deliverable->ulid,
            'title' => $deliverable->title,
            'status' => self::status($deliverable->status),
            'platform' => $deliverable->platform?->name,
            'format' => $deliverable->contentFormat?->name,
            'deadline' => $deliverable->deadline->toDateString(),
            'deadline_flag' => $deliverable->deadlineFlag(),
            'days_to_deadline' => $deliverable->daysToDeadline(),
            'draft_url' => $deliverable->draft_url,
            'content_url' => $deliverable->content_url,
            'published_at' => $deliverable->published_at?->toDateString(),
            'published_on_time' => $deliverable->publishedOnTime(),
            'is_verified' => $deliverable->verified_at !== null,
            // Jenis kiriman talent yang menunggu dicek (draft/final), bila ada.
            'pending_submission' => $deliverable->pendingSubmission?->type,
            'last_status_changed_at' => $deliverable->last_status_changed_at->toIso8601String(),
            'collaboration' => [
                'ulid' => $collaboration->ulid,
                'reference_no' => $collaboration->reference_no,
                'talent' => $collaboration->talent->name,
                'talent_ulid' => $collaboration->talent->ulid,
                'pic' => $collaboration->pic?->name,
                'campaign' => $collaboration->campaign?->name,
            ],
        ];
    }

    /**
     * @return array{value: string, label: string, badge: string}
     */
    public static function status(DeliverableStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'badge' => $status->badge()];
    }

    /**
     * @return list<array{value: string, label: string, badge: string}>
     */
    public static function statusOptions(): array
    {
        return array_map(fn (DeliverableStatus $s) => self::status($s), DeliverableStatus::cases());
    }

    /**
     * Jumlah konten per kelompok untuk ringkasan (tab kerja sama dan tab talent).
     *
     * @param  Collection<int, Deliverable>  $deliverables
     * @return array{total: int, active: int, not_started: int, in_progress: int, in_review: int, revision_required: int, approved: int, published: int, overdue: int, due_soon: int}
     */
    public static function counts(Collection $deliverables): array
    {
        $by = fn (DeliverableStatus ...$statuses) => $deliverables->filter(fn (Deliverable $d) => in_array($d->status, $statuses, true))->count();

        return [
            'total' => $deliverables->count(),
            'active' => $deliverables->filter(fn (Deliverable $d) => $d->status !== DeliverableStatus::Cancelled)->count(),
            'not_started' => $by(DeliverableStatus::NotStarted),
            'in_progress' => $by(DeliverableStatus::InProgress),
            'in_review' => $by(DeliverableStatus::InReview),
            'revision_required' => $by(DeliverableStatus::RevisionRequired),
            'approved' => $by(DeliverableStatus::Approved, DeliverableStatus::Scheduled),
            'published' => $by(DeliverableStatus::Published),
            'overdue' => $deliverables->filter(fn (Deliverable $d) => $d->isOverdue())->count(),
            'due_soon' => $deliverables->filter(fn (Deliverable $d) => $d->isDueSoon())->count(),
        ];
    }

    /**
     * Pilihan untuk dialog tambah/ubah konten. Master nonaktif tetap muncul bila sedang dipakai.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(?Deliverable $deliverable = null): array
    {
        $options = fn (string $model, ?int $current) => $model::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($current, fn ($q) => $q->orWhere('id', $current)))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Model $m) => ['value' => $m->getKey(), 'label' => $m->getAttribute('name')])
            ->all();

        return [
            'platforms' => $options(Platform::class, $deliverable?->platform_id),
            'formats' => $options(ContentFormat::class, $deliverable?->content_format_id),
            'maxQuantity' => SaveDeliverable::MAX_QUANTITY,
        ];
    }
}
