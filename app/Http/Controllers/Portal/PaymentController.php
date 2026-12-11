<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Portal\Support\PortalPresenter;
use App\Domain\Portal\Support\PortalScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pembayaran di portal (FR-PTL-08): status dan termin, tanpa rekening/catatan/dokumen. */
class PaymentController extends PortalController
{
    public function index(Request $request): Response
    {
        $requests = PortalScope::paymentRequests($this->talent($request))
            ->with(['terms', 'paymentType', 'collaboration.campaign'])
            ->latest('id')
            ->get();

        $active = $requests->where('status', '!=', PaymentRequestStatus::Cancelled);

        return Inertia::render('portal/pembayaran', [
            'payments' => $requests
                // Yang masih berjalan di atas, lalu lunas, lalu dibatalkan.
                ->sortBy(fn (PaymentRequest $r) => match ($r->status) {
                    PaymentRequestStatus::Unpaid, PaymentRequestStatus::PartiallyPaid => 0,
                    PaymentRequestStatus::Paid => 1,
                    PaymentRequestStatus::Cancelled => 2,
                })
                ->map(fn (PaymentRequest $r) => PortalPresenter::payment($r))
                ->values(),
            'summary' => [
                'total' => (float) $active->sum('total_amount'),
                'paid' => (float) $active->sum(fn (PaymentRequest $r) => $r->terms->where('status', PaymentTermStatus::Paid)->sum('amount')),
            ],
        ]);
    }
}
