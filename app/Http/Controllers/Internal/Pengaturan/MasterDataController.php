<?php

namespace App\Http\Controllers\Internal\Pengaturan;

use App\Domain\MasterData\Enums\MasterDataType;
use App\Domain\MasterData\Models\MasterDataModel;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master data sistem (FR-SET-02). Dibaca oleh role dengan `master.view`;
 * ditambah/diubah hanya oleh pemilik `settings.manage` (Superadmin).
 * Master data tidak dihapus, hanya dinonaktifkan.
 */
class MasterDataController extends Controller
{
    public function index(Request $request, MasterDataType $jenis): Response
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $rows = $jenis->query()
            ->when($filters['cari'] ?? null, function (Builder $query, string $term) {
                $like = '%'.mb_strtolower($term).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like]));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'aktif'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (MasterDataModel $model) => $jenis->toRow($model));

        return Inertia::render('internal/pengaturan/master/index', [
            'jenis' => [
                'value' => $jenis->value,
                'label' => $jenis->label(),
                'description' => $jenis->description(),
                'extra_fields' => $jenis->extraFields(),
            ],
            'types' => array_map(fn (MasterDataType $t) => ['value' => $t->value, 'label' => $t->label()], MasterDataType::cases()),
            'rows' => $rows,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'canManage' => $request->user()->can('settings.manage'),
            'documentCategories' => array_map(
                fn (DocumentCategory $c) => ['value' => $c->value, 'label' => $c->label()],
                DocumentCategory::forPaymentRequest(),
            ),
        ]);
    }

    public function store(Request $request, MasterDataType $jenis): RedirectResponse
    {
        $data = $this->validated($request, $jenis);

        $model = $jenis->query()->create($data);

        return back()->with('success', "{$jenis->label()} \"{$model->name}\" ditambahkan.");
    }

    public function update(Request $request, MasterDataType $jenis, int $id): RedirectResponse
    {
        $model = $jenis->query()->findOrFail($id);

        $model->update($this->validated($request, $jenis, $model->id));

        return back()->with('success', "{$jenis->label()} \"{$model->name}\" diperbarui.");
    }

    public function toggleActive(MasterDataType $jenis, int $id): RedirectResponse
    {
        $model = $jenis->query()->findOrFail($id);

        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('success', $model->is_active
            ? "{$jenis->label()} \"{$model->name}\" diaktifkan."
            : "{$jenis->label()} \"{$model->name}\" dinonaktifkan dan tidak lagi muncul di pilihan form.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, MasterDataType $jenis, ?int $ignoreId = null): array
    {
        $request->merge([
            'code' => Str::lower(trim((string) $request->input('code'))),
            'tracking_url_template' => $request->filled('tracking_url_template') ? trim((string) $request->input('tracking_url_template')) : null,
        ]);

        $validated = $request->validate($jenis->rules($ignoreId), [], [
            'name' => 'Nama',
            'code' => 'Kode',
            'tracking_url_template' => 'Template URL pelacakan',
            'required_document_categories' => 'Dokumen wajib',
            'required_document_categories.*' => 'Dokumen wajib',
        ]);

        if ($jenis === MasterDataType::PaymentType) {
            $validated['required_document_categories'] = array_values($validated['required_document_categories'] ?? []);
        }

        return Arr::only($validated, ['name', 'code', 'is_active', ...$jenis->extraFields()]);
    }
}
