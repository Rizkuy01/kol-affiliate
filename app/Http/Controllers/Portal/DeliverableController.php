<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Content\Models\Deliverable;
use App\Domain\Portal\Support\PortalPresenter;
use App\Domain\Portal\Support\PortalScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Konten di portal (FR-PTL-06): dikelompokkan Perlu dikerjakan, Menunggu verifikasi, Selesai. */
class DeliverableController extends PortalController
{
    private const RELATIONS = ['platform', 'contentFormat', 'notes', 'collaboration.campaign'];

    public function index(Request $request): Response
    {
        $deliverables = PortalScope::deliverables($this->talent($request))
            ->with(self::RELATIONS)
            ->orderBy('deadline')->orderBy('id')
            ->get()
            ->map(fn (Deliverable $d) => PortalPresenter::deliverable($d))
            ->values();

        return Inertia::render('portal/konten/index', ['deliverables' => $deliverables]);
    }

    public function show(Request $request, string $deliverable): Response
    {
        $model = PortalScope::deliverable($this->talent($request), $deliverable)->load(self::RELATIONS);

        return Inertia::render('portal/konten/show', ['deliverable' => PortalPresenter::deliverable($model)]);
    }
}
