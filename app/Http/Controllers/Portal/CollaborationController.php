<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Portal\Support\PortalPresenter;
use App\Domain\Portal\Support\PortalScope;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\Shipment\Models\Shipment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Kerja Sama di portal (FR-PTL-03, FR-PTL-04): daftar dan detail milik talent sendiri. */
class CollaborationController extends PortalController
{
    private const SUMMARY_RELATIONS = ['campaign', 'allocations', 'shipments', 'deliverables', 'paymentRequests.terms'];

    public function index(Request $request): Response
    {
        $collaborations = PortalScope::collaborations($this->talent($request))
            ->with(self::SUMMARY_RELATIONS)
            ->latest('agreement_date')->latest('id')
            ->get()
            // Yang masih berjalan di atas; selesai dan dibatalkan di bawah.
            ->sortBy(fn (Collaboration $c) => match ($c->status) {
                CollaborationStatus::InProgress, CollaborationStatus::Agreed => 0,
                CollaborationStatus::OnHold => 1,
                CollaborationStatus::Completed => 2,
                default => 3,
            })
            ->map(fn (Collaboration $c) => PortalPresenter::collaboration($c))
            ->values();

        return Inertia::render('portal/kerja-sama/index', ['collaborations' => $collaborations]);
    }

    public function show(Request $request, string $collaboration): Response
    {
        $model = PortalScope::collaboration($this->talent($request), $collaboration);
        $model->load([
            ...self::SUMMARY_RELATIONS,
            'allocations.product.images',
            'shipments.courier', 'shipments.items.allocation.product', 'shipments.latestReceiptConfirmation',
            'deliverables.platform', 'deliverables.contentFormat', 'deliverables.notes', 'deliverables.latestSubmission',
            'paymentRequests.paymentType',
        ]);
        // Relasi balik untuk presenter tanpa query tambahan.
        $model->shipments->each->setRelation('collaboration', $model);
        $model->deliverables->each->setRelation('collaboration', $model);
        $model->paymentRequests->each->setRelation('collaboration', $model);

        return Inertia::render('portal/kerja-sama/show', [
            'collaboration' => [
                ...PortalPresenter::collaboration($model),
                'notes_for_talent' => $model->notes_for_talent,
            ],
            'products' => $model->allocations->map(fn (ProductAllocation $a) => PortalPresenter::product($a))->values(),
            'shipments' => $model->shipments->sortByDesc('id')->map(fn (Shipment $s) => PortalPresenter::shipment($s))->values(),
            'deliverables' => $model->deliverables->sortBy('deadline')->map(fn (Deliverable $d) => PortalPresenter::deliverable($d))->values(),
            'payments' => $model->paymentRequests
                ->sortBy(fn (PaymentRequest $r) => [$r->status === PaymentRequestStatus::Cancelled ? 1 : 0, -$r->id])
                ->map(fn (PaymentRequest $r) => PortalPresenter::payment($r))
                ->values(),
        ]);
    }
}
