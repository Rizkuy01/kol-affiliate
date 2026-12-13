<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Content\Actions\SubmitContent;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Portal\Support\PortalPresenter;
use App\Domain\Portal\Support\PortalScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Konten di portal (FR-PTL-06): dikelompokkan Perlu dikerjakan, Menunggu verifikasi, Selesai. */
class DeliverableController extends PortalController
{
    private const MESSAGES = [
        'url.required' => 'Link wajib diisi.',
        'url.url' => 'Link harus diawali https:// dan dapat dibuka, mis. https://www.instagram.com/reel/...',
    ];

    private const RELATIONS = ['platform', 'contentFormat', 'notes', 'collaboration.campaign', 'latestSubmission'];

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

    public function submitDraft(Request $request, string $deliverable, SubmitContent $submit): RedirectResponse
    {
        $model = PortalScope::deliverable($this->talent($request), $deliverable);
        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], self::MESSAGES);

        $submit->draft($model, $data, $request->user());

        return back()->with('success', 'Draft terkirim. Tim akan mereviewnya.');
    }

    public function submitFinal(Request $request, string $deliverable, SubmitContent $submit): RedirectResponse
    {
        $model = PortalScope::deliverable($this->talent($request), $deliverable);
        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
            'published_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], self::MESSAGES + [
            'published_at.required' => 'Tanggal tayang wajib diisi.',
            'published_at.before_or_equal' => 'Tanggal tayang tidak boleh setelah hari ini.',
        ]);

        $submit->final($model, $data, $request->user());

        return back()->with('success', 'Link konten terkirim. Tim akan mengeceknya.');
    }
}
