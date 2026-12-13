<?php

namespace App\Domain\Portal\Support;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\SubmitContent;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\ContentSubmission;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Models\DeliverableNote;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentItem;
use App\Domain\Shipment\Support\ShipmentPresenter;

/**
 * Data untuk Portal Talent. Sengaja terpisah dari presenter internal agar catatan internal,
 * rekening, dokumen, PIC, dan riwayat tidak pernah ikut terkirim (BR-TPL-07, FR-PTL-08).
 */
final class PortalPresenter
{
    /** Kelompok konten di portal (FR-PTL-06). */
    public const GROUP_TODO = 'todo';

    public const GROUP_WAITING = 'waiting';

    public const GROUP_DONE = 'done';

    /**
     * @return array<string, mixed>
     */
    public static function collaboration(Collaboration $collaboration): array
    {
        $deliverables = $collaboration->relationLoaded('deliverables') ? $collaboration->deliverables : collect();
        $activeDeliverables = $deliverables->where('status', '!=', DeliverableStatus::Cancelled);
        $payments = ($collaboration->relationLoaded('paymentRequests') ? $collaboration->paymentRequests : collect())
            ->where('status', '!=', PaymentRequestStatus::Cancelled);

        return [
            'ulid' => $collaboration->ulid,
            'reference_no' => $collaboration->reference_no,
            'campaign' => $collaboration->campaign?->name,
            'type' => $collaboration->type->label(),
            'status' => self::state($collaboration->status->value, $collaboration->status->label(), $collaboration->status->badge()),
            'is_active' => in_array($collaboration->status, [CollaborationStatus::Agreed, CollaborationStatus::InProgress, CollaborationStatus::OnHold], true),
            'agreement_date' => $collaboration->agreement_date?->toDateString(),
            'counts' => [
                'products' => $collaboration->relationLoaded('allocations') ? (int) $collaboration->allocations->sum('quantity') : 0,
                'shipments_in_transit' => $collaboration->relationLoaded('shipments')
                    ? $collaboration->shipments->where('status', ShipmentStatus::InTransit)->count()
                    : 0,
                'deliverables' => $activeDeliverables->count(),
                'deliverables_published' => $activeDeliverables->where('status', DeliverableStatus::Published)->count(),
                'deliverables_todo' => $activeDeliverables->filter(fn (Deliverable $d) => self::group($d) === self::GROUP_TODO)->count(),
                'payment_total' => (float) $payments->sum('total_amount'),
                'payment_paid' => (float) $payments->sum(fn (PaymentRequest $r) => $r->terms->where('status', PaymentTermStatus::Paid)->sum('amount')),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function product(ProductAllocation $allocation): array
    {
        return [
            'id' => $allocation->id,
            'name' => $allocation->product->name,
            'category' => $allocation->product->category,
            'quantity' => $allocation->quantity,
            // SRS-TBC-06: talent boleh melihat nilai barter (keputusan user).
            'unit_value' => $allocation->unit_value,
            'total_value' => $allocation->totalValue(),
            'cover_url' => $allocation->product->coverUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function shipment(Shipment $shipment): array
    {
        return [
            'ulid' => $shipment->ulid,
            'reference_no' => $shipment->reference_no,
            'status' => self::state($shipment->status->value, $shipment->status->label(), $shipment->status->badge()),
            'courier' => $shipment->courier?->name,
            'awb_number' => $shipment->awb_number,
            'tracking' => ShipmentPresenter::tracking($shipment),
            'shipped_at' => $shipment->shipped_at?->toDateString(),
            'estimated_arrival' => $shipment->estimated_arrival?->toDateString(),
            'received_at' => $shipment->received_at?->toDateString(),
            'recipient_name' => $shipment->recipient_name,
            'address_text' => $shipment->address_text,
            'items' => $shipment->items->map(fn (ShipmentItem $item) => [
                'name' => $item->allocation->product->name,
                'quantity' => $item->quantity,
            ])->values()->all(),
            'collaboration' => self::collaborationRef($shipment->collaboration),
            'confirmation' => self::receiptConfirmation($shipment),
            'can_confirm' => $shipment->status === ShipmentStatus::InTransit
                && $shipment->latestReceiptConfirmation?->status !== ReceiptConfirmation::STATUS_PENDING,
        ];
    }

    /**
     * Konfirmasi terima terakhir. Konfirmasi terverifikasi tidak perlu ditampilkan lagi:
     * statusnya sudah tercermin sebagai Diterima.
     *
     * @return array<string, mixed>|null
     */
    private static function receiptConfirmation(Shipment $shipment): ?array
    {
        $confirmation = $shipment->latestReceiptConfirmation;
        if (! $confirmation || $confirmation->status === ReceiptConfirmation::STATUS_VERIFIED) {
            return null;
        }

        return [
            'status' => $confirmation->status,
            'received_at' => $confirmation->received_at->toDateString(),
            'confirmed_at' => $confirmation->confirmed_at->toIso8601String(),
            'review_note' => $confirmation->status === ReceiptConfirmation::STATUS_REJECTED ? $confirmation->review_note : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function deliverable(Deliverable $deliverable): array
    {
        $todo = self::group($deliverable) === self::GROUP_TODO;

        return [
            'ulid' => $deliverable->ulid,
            'title' => $deliverable->title,
            'platform' => $deliverable->platform?->name,
            'format' => $deliverable->contentFormat?->name,
            'brief' => $deliverable->brief,
            'deadline' => $deliverable->deadline->toDateString(),
            // Penanda terlambat hanya bila konten masih di tangan talent, bukan saat sedang direview tim.
            'deadline_flag' => $todo ? $deliverable->deadlineFlag() : null,
            'days_to_deadline' => $todo ? $deliverable->daysToDeadline() : null,
            'status' => self::state($deliverable->status->value, $deliverable->status->label(), $deliverable->status->badge()),
            'group' => self::group($deliverable),
            'next_step' => self::nextStep($deliverable),
            'draft_url' => $deliverable->draft_url,
            'content_url' => $deliverable->content_url,
            'published_at' => $deliverable->published_at?->toDateString(),
            // Hanya catatan "Untuk Talent"; catatan internal tidak pernah dikirim (BR-TPL-05).
            'notes' => $deliverable->relationLoaded('notes')
                ? $deliverable->notes
                    ->where('visibility', DeliverableNote::VISIBILITY_TALENT)
                    ->sortByDesc('id')
                    ->map(fn (DeliverableNote $note) => ['id' => $note->id, 'body' => $note->body, 'at' => $note->created_at?->toIso8601String()])
                    ->values()->all()
                : [],
            'collaboration' => self::collaborationRef($deliverable->collaboration),
            'submission' => self::submission($deliverable),
            'can_submit_draft' => in_array($deliverable->status, SubmitContent::DRAFT_FROM, true),
            'can_submit_final' => in_array($deliverable->status, SubmitContent::FINAL_FROM, true) && ! self::hasPendingSubmission($deliverable),
        ];
    }

    /**
     * Kiriman terakhir talent yang masih relevan: menunggu, atau link tayang yang ditolak
     * selama konten masih menunggu link tayang. Draft ditolak tampil sebagai catatan revisi.
     *
     * @return array<string, mixed>|null
     */
    private static function submission(Deliverable $deliverable): ?array
    {
        $submission = $deliverable->latestSubmission;
        $relevant = $submission && ($submission->isPending()
            || ($submission->status === ContentSubmission::STATUS_REJECTED && $submission->isFinal() && in_array($deliverable->status, SubmitContent::FINAL_FROM, true)));
        if (! $relevant) {
            return null;
        }

        return [
            'type' => $submission->type,
            'status' => $submission->status,
            'url' => $submission->url,
            'published_at' => $submission->published_at?->toDateString(),
            'submitted_at' => $submission->created_at?->toIso8601String(),
            'review_note' => $submission->status === ContentSubmission::STATUS_REJECTED ? $submission->review_note : null,
        ];
    }

    private static function hasPendingSubmission(Deliverable $deliverable): bool
    {
        return $deliverable->latestSubmission?->isPending() ?? false;
    }

    /**
     * Tanpa rekening, catatan Finance, maupun dokumen (FR-PTL-08).
     *
     * @return array<string, mixed>
     */
    public static function payment(PaymentRequest $request): array
    {
        $paid = (float) $request->terms->where('status', PaymentTermStatus::Paid)->sum('amount');

        return [
            'ulid' => $request->ulid,
            'reference_no' => $request->reference_no,
            'type' => $request->paymentType?->name,
            'reason' => $request->reason,
            'status' => self::state($request->status->value, $request->status->label(), $request->status->badge()),
            'total_amount' => (float) $request->total_amount,
            'paid_amount' => $paid,
            'outstanding_amount' => $request->status === PaymentRequestStatus::Cancelled ? 0.0 : max(0, (float) $request->total_amount - $paid),
            'created_at' => $request->created_at?->toIso8601String(),
            'terms' => $request->terms->sortBy('sequence')->map(fn (PaymentTerm $term) => [
                'ulid' => $term->ulid,
                'name' => $term->name,
                'amount' => (float) $term->amount,
                'due_date' => $term->due_date?->toDateString(),
                'status' => self::state($term->status->value, $term->status->label(), $term->status->badge()),
                'paid_at' => $term->paid_at?->toDateString(),
            ])->values()->all(),
            'collaboration' => self::collaborationRef($request->collaboration),
        ];
    }

    public static function group(Deliverable $deliverable): string
    {
        if (self::hasPendingSubmission($deliverable)) {
            return self::GROUP_WAITING;
        }

        return match ($deliverable->status) {
            DeliverableStatus::InReview => self::GROUP_WAITING,
            DeliverableStatus::Published, DeliverableStatus::Cancelled => self::GROUP_DONE,
            default => self::GROUP_TODO,
        };
    }

    /** Langkah berikutnya untuk talent, ditulis dari sudut pandang talent. */
    public static function nextStep(Deliverable $deliverable): string
    {
        if (self::hasPendingSubmission($deliverable) && $deliverable->latestSubmission?->isFinal()) {
            return 'Link konten tayang sedang dicek tim. Anda akan dikabari hasilnya.';
        }

        return match ($deliverable->status) {
            DeliverableStatus::NotStarted, DeliverableStatus::InProgress => 'Buat konten sesuai brief, lalu kirim link draft untuk direview.',
            DeliverableStatus::InReview => 'Draft sedang direview tim. Anda akan dikabari hasilnya.',
            DeliverableStatus::RevisionRequired => 'Perbaiki sesuai catatan revisi, lalu kirim link draft baru.',
            DeliverableStatus::Approved, DeliverableStatus::Scheduled => 'Draft disetujui. Tayangkan konten, lalu kirim link postingannya.',
            DeliverableStatus::Published => 'Konten sudah tayang. Terima kasih!',
            DeliverableStatus::Cancelled => 'Konten ini dibatalkan dan tidak perlu dikerjakan.',
        };
    }

    /**
     * @return array{ulid: string, reference_no: string, campaign: string|null}
     */
    private static function collaborationRef(Collaboration $collaboration): array
    {
        return ['ulid' => $collaboration->ulid, 'reference_no' => $collaboration->reference_no, 'campaign' => $collaboration->campaign?->name];
    }

    /**
     * @return array{value: string, label: string, badge: string}
     */
    private static function state(string $value, string $label, string $badge): array
    {
        return ['value' => $value, 'label' => $label, 'badge' => $badge];
    }
}
