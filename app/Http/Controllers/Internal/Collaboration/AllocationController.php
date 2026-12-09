<?php

namespace App\Http\Controllers\Internal\Collaboration;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Actions\SaveAllocation;
use App\Domain\Product\Models\ProductAllocation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tab Produk di detail collaboration (FR-PRD-02..04).
 */
class AllocationController extends Controller
{
    public function store(Request $request, Collaboration $collaboration, SaveAllocation $save): RedirectResponse
    {
        Gate::authorize('manageProducts', $collaboration);

        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('is_active', true),
                Rule::unique('product_allocations', 'product_id')->where('collaboration_id', $collaboration->id),
            ],
            ...$this->rules(),
        ], [
            'product_id.exists' => 'Pilih produk yang aktif.',
            'product_id.unique' => 'Produk ini sudah dialokasikan. Ubah jumlahnya pada baris yang ada.',
        ], $this->attributes());

        $save->handle($collaboration, null, $data);

        return back()->with('success', 'Produk dialokasikan.');
    }

    public function update(Request $request, Collaboration $collaboration, string $allocation, SaveAllocation $save): RedirectResponse
    {
        Gate::authorize('manageProducts', $collaboration);

        $data = $request->validate($this->rules(), [], $this->attributes());

        $save->handle($collaboration, $this->find($collaboration, $allocation), $data);

        return back()->with('success', 'Alokasi produk diperbarui.');
    }

    public function destroy(Collaboration $collaboration, string $allocation): RedirectResponse
    {
        Gate::authorize('manageProducts', $collaboration);

        $model = $this->find($collaboration, $allocation);

        if ($model->shippedQuantity() > 0) {
            throw ValidationException::withMessages(['allocation' => 'Produk yang sudah masuk pengiriman tidak dapat dihapus.']);
        }

        $model->delete();

        return back()->with('success', 'Alokasi produk dihapus.');
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_value' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return ['product_id' => 'produk', 'quantity' => 'jumlah', 'unit_value' => 'nilai per unit', 'notes' => 'catatan'];
    }

    private function find(Collaboration $collaboration, string $ulid): ProductAllocation
    {
        return $collaboration->allocations()->with('product')->where('ulid', $ulid)->firstOrFail();
    }
}
