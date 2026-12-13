<?php

namespace App\Http\Controllers\Internal\Shipment;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Export\Exporter;
use App\Domain\Export\ExportSheet;
use App\Domain\Export\Sheets\ShipmentSheet;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Domain\Shipment\Actions\BulkChangeShipmentStatus;
use App\Domain\Shipment\Actions\ChangeShipmentStatus;
use App\Domain\Shipment\Actions\ReviewReceiptConfirmation;
use App\Domain\Shipment\Actions\SaveShipment;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\ReceiptConfirmation;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Models\ShipmentItem;
use App\Domain\Shipment\Models\ShipmentNote;
use App\Domain\Shipment\Support\ShipmentPresenter;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengiriman (FR-SHP-01..09): daftar global, detail, dan pengelolaan oleh Admin.
 */
class ShipmentController extends Controller
{
    /** Batas jumlah pengiriman per ubah status massal (cukup untuk satu halaman daftar terbesar). */
    public const BULK_LIMIT = 100;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $this->listFilters($request);

        $base = fn () => Shipment::query()->whereHas('collaboration');

        $shipments = $this->listQuery($filters)
            ->with(ShipmentPresenter::SUMMARY_RELATIONS)
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (Shipment $shipment) => [
                ...ShipmentPresenter::summary($shipment),
                // Untuk ubah status massal: status tujuan yang sah bagi pengiriman ini.
                'next_statuses' => array_map(fn (ShipmentStatus $s) => $s->value, $shipment->status->nextStatuses()),
            ]);

        $counts = $base()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $count = fn (ShipmentStatus ...$statuses) => (int) collect($statuses)->sum(fn (ShipmentStatus $s) => $counts[$s->value] ?? 0);

        return Inertia::render('internal/pengiriman/index', [
            'shipments' => $shipments,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
                'ekspedisi' => (string) ($filters['ekspedisi'] ?? ''),
                'pic' => (string) ($filters['pic'] ?? ''),
                'macet' => ($filters['macet'] ?? false) ? '1' : '',
                'konfirmasi' => ($filters['konfirmasi'] ?? false) ? '1' : '',
                'dari' => $filters['dari'] ?? '',
                'sampai' => $filters['sampai'] ?? '',
            ],
            'summary' => [
                'preparing' => $count(ShipmentStatus::Packing, ShipmentStatus::Ready),
                'in_transit' => $count(ShipmentStatus::InTransit),
                'stuck' => $base()->stuck()->count(),
                'awaiting_confirmation' => $base()->has('pendingReceiptConfirmation')->count(),
                'problem' => $count(ShipmentStatus::Failed, ShipmentStatus::Returned),
                'delivered_this_month' => $base()->where('status', ShipmentStatus::Delivered->value)
                    ->whereBetween('received_at', [CarbonImmutable::now()->startOfMonth()->toDateString(), CarbonImmutable::now()->endOfMonth()->toDateString()])
                    ->count(),
            ],
            'stuckDays' => Shipment::stuckAfterDays(),
            'presetFilter' => ($filters['masalah'] ?? false) ? ['param' => 'masalah', 'label' => 'Pengiriman bermasalah'] : null,
            'statuses' => ShipmentStatus::options(),
            'statusOptions' => array_map(fn (ShipmentStatus $s) => ShipmentPresenter::status($s), ShipmentStatus::cases()),
            'canBulkChangeStatus' => $request->user()->can('bulkChangeStatus', Shipment::class),
            'couriers' => Courier::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Courier $c) => ['value' => (string) $c->id, 'label' => $c->name])->all(),
            'pics' => User::query()->internal()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all(),
        ]);
    }

    /** Export daftar pengiriman sesuai filter aktif (FR-DAT-03). */
    public function export(Request $request, Exporter $exporter): StreamedResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $this->listFilters($request);

        return $exporter->download(
            ShipmentSheet::make('Daftar pengiriman', $this->listQuery($filters), ExportSheet::describeFilters($filters)),
            (string) $request->query('format', 'xlsx'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function listFilters(Request $request): array
    {
        return $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'ekspedisi' => ['nullable', 'integer'],
            'pic' => ['nullable', 'integer'],
            'macet' => ['nullable', 'boolean'],
            'konfirmasi' => ['nullable', 'boolean'],
            'masalah' => ['nullable', 'boolean'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Shipment>
     */
    private function listQuery(array $filters): Builder
    {
        return Shipment::query()->whereHas('collaboration')
            ->when($filters['cari'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['ekspedisi'] ?? null, fn (Builder $q, int $id) => $q->where('courier_id', $id))
            ->when($filters['pic'] ?? null, fn (Builder $q, int $id) => $q->whereHas('collaboration', fn (Builder $c) => $c->where('pic_user_id', $id)))
            ->when($filters['macet'] ?? false, fn (Builder $q) => $q->stuck())
            ->when($filters['konfirmasi'] ?? false, fn (Builder $q) => $q->has('pendingReceiptConfirmation'))
            ->when($filters['masalah'] ?? false, fn (Builder $q) => $q->problem())
            // Periode memakai tanggal kirim; pengiriman yang belum dikirim memakai tanggal dibuat.
            ->when($filters['dari'] ?? null, fn (Builder $q, string $date) => $q->whereRaw('COALESCE(shipped_at, DATE(created_at)) >= ?', [$date]))
            ->when($filters['sampai'] ?? null, fn (Builder $q, string $date) => $q->whereRaw('COALESCE(shipped_at, DATE(created_at)) <= ?', [$date]))
            ->latest('id');
    }

    public function show(Request $request, Shipment $shipment, ActivityHistory $history): Response
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            ...ShipmentPresenter::SUMMARY_RELATIONS,
            'items.allocation.product.images',
            'notes.author',
            'attachments.uploader',
            'creator',
            'pendingReceiptConfirmation.user',
        ]);
        $user = $request->user();
        $collaboration = $shipment->collaboration;

        return Inertia::render('internal/pengiriman/show', [
            'shipment' => [
                ...ShipmentPresenter::summary($shipment),
                'courier_id' => $shipment->courier_id,
                'talent_address_id' => $shipment->talent_address_id,
                'recipient_phone' => $shipment->recipient_phone,
                'address_text' => $shipment->address_text,
                'created_by' => $shipment->creator?->name,
                'created_at' => $shipment->created_at?->toIso8601String(),
                'items' => $shipment->items->map(fn (ShipmentItem $item) => [
                    'allocation' => $item->allocation->ulid,
                    'product_ulid' => $item->allocation->product->ulid,
                    'name' => $item->allocation->product->name,
                    'sku' => $item->allocation->product->sku,
                    'cover_url' => $item->allocation->product->coverUrl(),
                    'quantity' => $item->quantity,
                    'allocated' => $item->allocation->quantity,
                ])->values(),
                'collaboration' => [
                    ...ShipmentPresenter::summary($shipment)['collaboration'],
                    'status' => ['label' => $collaboration->status->label(), 'badge' => $collaboration->status->badge()],
                    'talent_ulid' => $collaboration->talent->ulid,
                ],
            ],
            'notes' => $shipment->notes->map(fn (ShipmentNote $note) => [
                'id' => $note->id,
                'body' => $note->body,
                'by' => $note->author?->name,
                'at' => $note->created_at?->toIso8601String(),
            ])->values(),
            'proofs' => $shipment->attachments->map(fn (Attachment $file) => [
                'ulid' => $file->ulid,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size_bytes' => $file->size_bytes,
                'uploaded_by' => $file->uploader?->name,
                'created_at' => $file->created_at?->toIso8601String(),
                'url' => route('internal.pengiriman.bukti.download', [$shipment, $file->ulid]),
            ])->values(),
            'receiptConfirmation' => $this->confirmationProps($shipment),
            'nextStatuses' => array_map(fn (ShipmentStatus $s) => ShipmentPresenter::status($s), $shipment->status->nextStatuses()),
            'isFinal' => $shipment->status->isFinal(),
            'allowsItemChanges' => $shipment->status->allowsItemChanges(),
            // SRS §5.5: sarankan kerja sama dimulai saat barang sudah dikirim, tanpa mengubah otomatis.
            'suggestCollaborationStart' => $collaboration->status === CollaborationStatus::Agreed
                && in_array($shipment->status, [ShipmentStatus::InTransit, ShipmentStatus::Delivered], true),
            'formOptions' => $user->can('update', $shipment) ? ShipmentPresenter::formOptions($collaboration, $shipment) : null,
            'activities' => $user->can('viewActivity', $shipment)
                ? ActivityResource::collection($history->for($shipment))->resolve($request)
                : null,
            'can' => [
                'update' => $user->can('update', $shipment),
                'changeStatus' => $user->can('changeStatus', $shipment),
                'addNote' => $user->can('addNote', $shipment),
                'manageProof' => $user->can('manageProof', $shipment),
                'viewCollaboration' => $user->can('view', $collaboration),
            ],
        ]);
    }

    public function store(Request $request, Collaboration $collaboration, SaveShipment $save): RedirectResponse
    {
        Gate::authorize('create', [Shipment::class, $collaboration]);

        $shipment = $save->handle($collaboration, null, $this->validated($request, creating: true), $request->user());

        return to_route('internal.pengiriman.show', $shipment)->with('success', "Pengiriman {$shipment->reference_no} dibuat.");
    }

    public function update(Request $request, Shipment $shipment, SaveShipment $save): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $save->handle($shipment->collaboration, $shipment, $this->validated($request, creating: false), $request->user());

        return back()->with('success', 'Perubahan pengiriman disimpan.');
    }

    public function changeStatus(Request $request, Shipment $shipment, ChangeShipmentStatus $change): RedirectResponse
    {
        Gate::authorize('changeStatus', $shipment);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'awb_number' => ['nullable', 'string', 'max:100'],
            'shipped_at' => ['nullable', 'date', 'before_or_equal:today'],
            'received_at' => ['nullable', 'date', 'before_or_equal:today'],
            'proof' => ['nullable', ...StoreAttachment::RULES],
        ], [], [
            'note' => 'catatan',
            'awb_number' => 'nomor resi',
            'shipped_at' => 'tanggal kirim',
            'received_at' => 'tanggal diterima',
            'proof' => 'bukti terima',
        ]);

        $to = ShipmentStatus::from($data['status']);
        $change->handle($shipment, $to, $data, $request->user());

        return back()->with('success', "Status pengiriman diubah menjadi {$to->label()}.");
    }

    public function bulkChangeStatus(Request $request, BulkChangeShipmentStatus $bulk): RedirectResponse
    {
        Gate::authorize('bulkChangeStatus', Shipment::class);

        $data = $request->validate([
            'shipments' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'shipments.*' => ['required', 'string', 'distinct'],
            'status' => ['required', Rule::enum(ShipmentStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'awb_numbers' => ['nullable', 'array'],
            'awb_numbers.*' => ['nullable', 'string', 'max:100'],
            'shipped_at' => ['nullable', 'date', 'before_or_equal:today'],
            'received_at' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'shipments.required' => 'Pilih minimal satu pengiriman.',
            'shipments.max' => 'Maksimal '.self::BULK_LIMIT.' pengiriman sekali ubah.',
        ], [
            'note' => 'catatan',
            'awb_numbers.*' => 'nomor resi',
            'shipped_at' => 'tanggal kirim',
            'received_at' => 'tanggal diterima',
        ]);

        $shipments = Shipment::query()
            ->whereIn('ulid', $data['shipments'])
            ->with('collaboration')
            ->orderBy('id')
            ->get();

        $to = ShipmentStatus::from($data['status']);
        $result = $bulk->handle(
            $shipments,
            $to,
            collect($data)->only(['note', 'shipped_at', 'received_at'])->all(),
            $data['awb_numbers'] ?? [],
            $request->user(),
        );

        $changed = count($result['changed']);
        $skipped = count($result['skipped']);
        $message = $changed > 0
            ? "{$changed} pengiriman diubah menjadi {$to->label()}.".($skipped > 0 ? " {$skipped} dilewati." : '')
            : 'Tidak ada pengiriman yang diubah.';

        return back()
            ->with($changed > 0 ? 'success' : 'error', $message)
            ->with('bulkResult', ['status' => $to->label(), ...$result]);
    }

    public function storeNote(Request $request, Shipment $shipment, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('addNote', $shipment);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']], [], ['body' => 'catatan']);

        $shipment->notes()->create(['body' => trim($data['body']), 'created_by' => $request->user()->id]);
        $recorder->action($shipment, 'note_added', 'Catatan kendala/follow-up ditambahkan');

        return back()->with('success', 'Catatan ditambahkan.');
    }

    public function verifyConfirmation(Request $request, Shipment $shipment, ReceiptConfirmation $confirmation, ReviewReceiptConfirmation $review): RedirectResponse
    {
        Gate::authorize('changeStatus', $shipment);

        $review->verify($shipment, $confirmation, $request->user());

        return back()->with('success', 'Penerimaan diverifikasi. Status pengiriman menjadi Diterima.');
    }

    public function rejectConfirmation(Request $request, Shipment $shipment, ReceiptConfirmation $confirmation, ReviewReceiptConfirmation $review): RedirectResponse
    {
        Gate::authorize('changeStatus', $shipment);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], ['reason.required' => 'Alasan penolakan wajib diisi.']);
        $review->reject($shipment, $confirmation, trim($data['reason']), $request->user());

        return back()->with('success', 'Konfirmasi ditolak. Talent sudah diberi tahu.');
    }

    /**
     * Konfirmasi terima dari talent yang menunggu verifikasi.
     *
     * @return array<string, mixed>|null
     */
    private function confirmationProps(Shipment $shipment): ?array
    {
        $confirmation = $shipment->pendingReceiptConfirmation;
        if (! $confirmation) {
            return null;
        }

        $photo = $confirmation->attachment_id
            ? $shipment->attachments->firstWhere('id', $confirmation->attachment_id)
            : null;

        return [
            'id' => $confirmation->id,
            'received_at' => $confirmation->received_at->toDateString(),
            'confirmed_at' => $confirmation->confirmed_at->toIso8601String(),
            'note' => $confirmation->note,
            'by' => $confirmation->user?->name,
            'photo' => $photo ? [
                'original_name' => $photo->original_name,
                'mime_type' => $photo->mime_type,
                'url' => route('internal.pengiriman.bukti.download', [$shipment, $photo->ulid]),
            ] : null,
            // Verifikasi hanya mengubah status dari Dalam pengiriman; selain itu tim memutuskan manual.
            'can_verify' => $shipment->status === ShipmentStatus::InTransit,
        ];
    }

    public function storeProof(Request $request, Shipment $shipment, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageProof', $shipment);

        $data = $request->validate(['file' => ['required', ...StoreAttachment::RULES]], [], ['file' => 'bukti terima']);

        $attachment = $store->handle($shipment, 'shipment', $data['file'], DocumentCategory::ReceiptProof, $request->user());
        $recorder->action($shipment, 'proof_uploaded', 'Bukti terima diunggah', ['file' => $attachment->original_name]);

        return back()->with('success', 'Bukti terima diunggah.');
    }

    public function downloadProof(Shipment $shipment, string $attachment): StreamedResponse
    {
        Gate::authorize('view', $shipment);

        $file = $shipment->attachments()->where('ulid', $attachment)->firstOrFail();
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    public function destroyProof(Shipment $shipment, string $attachment, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageProof', $shipment);

        $file = $shipment->attachments()->where('ulid', $attachment)->firstOrFail();
        $store->delete($file);
        $recorder->action($shipment, 'proof_deleted', 'Bukti terima dihapus', ['file' => $file->original_name]);

        return back()->with('success', 'Bukti terima dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'courier_id' => ['required', 'integer', Rule::exists('couriers', 'id')],
            'talent_address_id' => ['nullable', 'integer'],
            'awb_number' => ['nullable', 'string', 'max:100'],
            'shipped_at' => ['nullable', 'date', 'before_or_equal:today'],
            'estimated_arrival' => ['nullable', 'date'],
            'status' => $creating
                ? ['required', Rule::in([ShipmentStatus::Packing->value, ShipmentStatus::Ready->value, ShipmentStatus::InTransit->value])]
                : ['prohibited'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.allocation' => ['required', 'string', 'size:26', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [], [
            'courier_id' => 'ekspedisi',
            'talent_address_id' => 'alamat',
            'awb_number' => 'nomor resi',
            'shipped_at' => 'tanggal kirim',
            'estimated_arrival' => 'estimasi tiba',
            'items.*.quantity' => 'jumlah',
        ]);
    }

    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $statuses = SearchTerm::matchingKeys(
            collect(ShipmentStatus::cases())->mapWithKeys(fn (ShipmentStatus $s) => [$s->value => $s->label()])->all(),
            $term,
        );

        $query->where(function (Builder $q) use ($like, $statuses) {
            $q->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                ->orWhereRaw('LOWER(awb_number) LIKE ?', [$like])
                ->orWhereRaw('LOWER(recipient_name) LIKE ?', [$like])
                ->orWhereHas('courier', fn (Builder $c) => $c->whereRaw('LOWER(name) LIKE ?', [$like]))
                ->orWhereHas('collaboration', fn (Builder $c) => $c->where(fn (Builder $c) => $c
                    ->whereRaw('LOWER(reference_no) LIKE ?', [$like])
                    ->orWhereHas('talent', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like]))))
                ->when($statuses !== [], fn (Builder $q) => $q->orWhereIn('status', $statuses));
        });
    }
}
