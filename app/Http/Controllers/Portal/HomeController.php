<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Portal\Support\PortalPresenter;
use App\Domain\Portal\Support\PortalScope;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Beranda Portal Talent (FR-PTL-01): ringkasan yang perlu perhatian talent. */
class HomeController extends PortalController
{
    /** Jumlah konten terdekat yang ditampilkan. */
    public const UPCOMING_LIMIT = 3;

    /** Status konten yang masih menunggu tindakan talent. */
    private const TODO_STATUSES = [
        DeliverableStatus::NotStarted, DeliverableStatus::InProgress, DeliverableStatus::RevisionRequired,
        DeliverableStatus::Approved, DeliverableStatus::Scheduled,
    ];

    public function __invoke(Request $request): Response
    {
        $talent = $this->talent($request);
        $active = [CollaborationStatus::Agreed->value, CollaborationStatus::InProgress->value];
        $todo = array_map(fn (DeliverableStatus $s) => $s->value, self::TODO_STATUSES);

        $upcoming = PortalScope::deliverables($talent)
            ->whereIn('status', $todo)
            ->withoutPendingSubmission()
            ->with(['platform', 'contentFormat', 'collaboration.campaign', 'latestSubmission'])
            ->orderBy('deadline')
            ->limit(self::UPCOMING_LIMIT)
            ->get();

        $lastPaid = PaymentTerm::query()
            ->whereIn('payment_request_id', PortalScope::paymentRequests($talent)->select('id'))
            ->where('status', PaymentTermStatus::Paid->value)
            ->with('paymentRequest.collaboration.campaign')
            ->latest('paid_at')->latest('id')
            ->first();

        $openRequests = PortalScope::paymentRequests($talent)
            ->whereIn('status', [PaymentRequestStatus::Unpaid->value, PaymentRequestStatus::PartiallyPaid->value])
            ->pluck('id');

        return Inertia::render('portal/home', [
            'talentName' => $talent->name,
            'activeCollaborations' => PortalScope::collaborations($talent)->whereIn('status', $active)->count(),
            'shipments' => PortalScope::shipments($talent)
                ->where('status', ShipmentStatus::InTransit->value)
                ->with(['courier', 'items.allocation.product', 'collaboration.campaign', 'latestReceiptConfirmation'])
                ->latest('shipped_at')
                ->get()
                ->map(fn (Shipment $shipment) => PortalPresenter::shipment($shipment))
                ->values(),
            'deliverables' => $upcoming->map(fn (Deliverable $d) => PortalPresenter::deliverable($d))->values(),
            'deliverableCounts' => [
                'todo' => PortalScope::deliverables($talent)->whereIn('status', $todo)->withoutPendingSubmission()->count(),
                'revision' => PortalScope::deliverables($talent)->where('status', DeliverableStatus::RevisionRequired->value)->count(),
                // Hanya yang masih di tangan talent; konten yang sedang direview tidak dihitung.
                'overdue' => PortalScope::deliverables($talent)->whereIn('status', $todo)->withoutPendingSubmission()->where('deadline', '<', Deliverable::today()->toDateString())->count(),
            ],
            'payment' => [
                'outstanding' => (float) PaymentTerm::query()
                    ->whereIn('payment_request_id', $openRequests)
                    ->where('status', PaymentTermStatus::Unpaid->value)
                    ->sum('amount'),
                'last_paid' => $lastPaid ? [
                    'name' => $lastPaid->name,
                    'amount' => (float) $lastPaid->amount,
                    'paid_at' => $lastPaid->paid_at?->toDateString(),
                    'campaign' => $lastPaid->paymentRequest->collaboration->campaign?->name,
                    'reference_no' => $lastPaid->paymentRequest->collaboration->reference_no,
                ] : null,
            ],
        ]);
    }
}
