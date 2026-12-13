<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
});

describe('master produk (FR-PRD-01)', function () {
    test('semua role internal dapat melihat daftar produk', function (Role $role) {
        Product::factory()->count(2)->create();

        $this->actingAs(userWithRole($role))->get('/app/produk')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('internal/produk/index')
            ->has('products.data', 2)
            ->where('canManage', in_array($role, [Role::Admin, Role::Superadmin], true)));
    })->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

    test('talent tidak dapat membuka master produk', function () {
        $this->actingAs(userWithRole(Role::Talent))->get('/app/produk')->assertForbidden();
    });

    test('hanya Admin dan Superadmin yang dapat mengelola produk', function (Role $role) {
        $product = Product::factory()->create();
        $user = userWithRole($role);

        $this->actingAs($user)->post('/app/produk', ['sku' => 'A-1', 'name' => 'A', 'reference_value' => 1000])->assertForbidden();
        $this->actingAs($user)->put("/app/produk/{$product->ulid}", ['sku' => 'A-1', 'name' => 'A', 'reference_value' => 1000])->assertForbidden();
        $this->actingAs($user)->patch("/app/produk/{$product->ulid}/status")->assertForbidden();
        $this->actingAs($user)->delete("/app/produk/{$product->ulid}")->assertForbidden();
    })->with([Role::Finance, Role::Management]);

    test('Admin menambah produk; SKU disimpan huruf besar dan harus unik', function () {
        $this->actingAs($this->admin)
            ->post('/app/produk', ['sku' => ' skn-srm-01 ', 'name' => 'Serum', 'category' => 'Skincare', 'reference_value' => 189000])
            ->assertSessionHasNoErrors();

        expect(Product::query()->first())
            ->sku->toBe('SKN-SRM-01')
            ->reference_value->toBe(189000)
            ->is_active->toBeTrue();

        $this->actingAs($this->admin)
            ->post('/app/produk', ['sku' => 'SKN-SRM-01', 'name' => 'Lain', 'reference_value' => 1000])
            ->assertSessionHasErrors(['sku' => 'SKU sudah dipakai produk lain.']);

        $this->actingAs($this->admin)
            ->post('/app/produk', ['sku' => 'SKU BAD!', 'name' => 'Lain', 'reference_value' => -5])
            ->assertSessionHasErrors(['sku', 'reference_value']);
    });

    test('produk yang sudah dialokasikan hanya dapat dinonaktifkan', function () {
        $allocated = Product::factory()->create();
        ProductAllocation::factory()->create(['product_id' => $allocated->id]);
        $unused = Product::factory()->create();

        $this->actingAs($this->admin)->delete("/app/produk/{$allocated->ulid}")->assertForbidden();
        $this->actingAs($this->admin)->patch("/app/produk/{$allocated->ulid}/status")->assertRedirect();
        $this->actingAs($this->admin)->delete("/app/produk/{$unused->ulid}")->assertRedirect();

        expect($allocated->fresh()->is_active)->toBeFalse()
            ->and(Product::query()->whereKey($unused->id)->exists())->toBeFalse();
    });

    test('pencarian global dan filter', function () {
        Product::factory()->create(['sku' => 'SKN-1', 'name' => 'Serum Vitamin C', 'category' => 'Skincare']);
        Product::factory()->create(['sku' => 'GDG-1', 'name' => 'Earbuds', 'category' => 'Gadget']);
        Product::factory()->inactive()->create(['sku' => 'HRC-1', 'name' => 'Shampoo', 'category' => 'Haircare']);

        $count = fn (string $query) => count($this->actingAs($this->admin)->get("/app/produk?{$query}")->viewData('page')['props']['products']['data']);

        expect($count('cari=vitamin'))->toBe(1)
            ->and($count('cari=gdg'))->toBe(1)
            ->and($count('cari=nonaktif'))->toBe(1)
            ->and($count('kategori=Gadget'))->toBe(1)
            ->and($count('status=aktif'))->toBe(2);
    });
});

describe('alokasi di kerja sama (FR-PRD-02..04)', function () {
    beforeEach(function () {
        $this->collaboration = Collaboration::factory()->status(CollaborationStatus::Agreed)->create();
        $this->product = Product::factory()->create(['name' => 'Serum', 'reference_value' => 150000]);
    });

    test('nilai per unit terisi dari nilai acuan dan tidak berubah saat nilai acuan diubah', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $this->product->id, 'quantity' => 3])
            ->assertSessionHasNoErrors();

        $allocation = $this->collaboration->allocations()->firstOrFail();
        expect($allocation->unit_value)->toBe(150000)
            ->and($allocation->totalValue())->toBe(450000);

        $this->actingAs($this->admin)->put("/app/produk/{$this->product->ulid}", [
            'sku' => $this->product->sku,
            'name' => 'Serum',
            'reference_value' => 200000,
        ]);

        expect($allocation->fresh()->unit_value)->toBe(150000);
    });

    test('nilai per unit dapat disesuaikan saat menambah dan mengubah', function () {
        $this->actingAs($this->admin)->post("/app/collaboration/{$this->collaboration->ulid}/produk", [
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_value' => 120000,
            'notes' => 'Varian warna merah',
        ]);

        $allocation = $this->collaboration->allocations()->firstOrFail();
        expect($allocation->unit_value)->toBe(120000);

        $this->actingAs($this->admin)
            ->put("/app/collaboration/{$this->collaboration->ulid}/produk/{$allocation->ulid}", ['quantity' => 5, 'unit_value' => 100000])
            ->assertSessionHasNoErrors();

        expect($allocation->fresh())
            ->quantity->toBe(5)
            ->unit_value->toBe(100000)
            ->notes->toBeNull();
    });

    test('produk nonaktif, produk ganda, dan jumlah nol ditolak', function () {
        $inactive = Product::factory()->inactive()->create();
        ProductAllocation::factory()->create(['collaboration_id' => $this->collaboration->id, 'product_id' => $this->product->id]);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $inactive->id, 'quantity' => 1])
            ->assertSessionHasErrors(['product_id' => 'Pilih produk yang aktif.']);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $this->product->id, 'quantity' => 1])
            ->assertSessionHasErrors('product_id');

        $other = Product::factory()->create();
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $other->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');
    });

    test('alokasi terkunci pada kerja sama yang selesai atau dibatalkan', function (CollaborationStatus $status) {
        $collaboration = Collaboration::factory()->status($status)->create();

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$collaboration->ulid}/produk", ['product_id' => $this->product->id, 'quantity' => 1])
            ->assertForbidden();
    })->with([CollaborationStatus::Completed, CollaborationStatus::Cancelled]);

    test('hanya Admin dan Superadmin yang dapat mengalokasikan produk', function (Role $role) {
        $this->actingAs(userWithRole($role))
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $this->product->id, 'quantity' => 1])
            ->assertForbidden();
    })->with([Role::Management]);

    test('alokasi dari kerja sama lain tidak dapat diubah lewat URL kerja sama ini', function () {
        $foreign = ProductAllocation::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/app/collaboration/{$this->collaboration->ulid}/produk/{$foreign->ulid}")
            ->assertNotFound();
    });

    test('perubahan alokasi tercatat di riwayat kerja sama', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/produk", ['product_id' => $this->product->id, 'quantity' => 1]);
        $allocation = $this->collaboration->allocations()->firstOrFail();
        $this->actingAs($this->admin)->delete("/app/collaboration/{$this->collaboration->ulid}/produk/{$allocation->ulid}");

        $descriptions = Activity::query()
            ->where('subject_type', $this->collaboration->getMorphClass())
            ->where('subject_id', $this->collaboration->id)
            ->pluck('description')
            ->all();

        expect($descriptions)->toContain('Produk "Serum" ditambahkan', 'Produk "Serum" dihapus');
    });

    test('detail kerja sama memuat alokasi dan pilihan produk yang belum dialokasikan', function () {
        ProductAllocation::factory()->create(['collaboration_id' => $this->collaboration->id, 'product_id' => $this->product->id, 'quantity' => 2, 'unit_value' => 100000]);
        $other = Product::factory()->create();
        Product::factory()->inactive()->create();

        $this->actingAs($this->admin)->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('allocations', 1)
            ->where('allocations.0.total_value', 200000)
            ->has('productOptions', 1)
            ->where('productOptions.0.id', $other->id)
            ->where('can.manageProducts', true));

        $this->actingAs(userWithRole(Role::Management))->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('allocations', 1)
            ->has('productOptions', 0)
            ->where('can.manageProducts', false));
    });
});

describe('rekap dan nilai barter (FR-PRD-05, FR-CMP-03)', function () {
    test('rekap per produk dan per campaign tanpa kerja sama yang dibatalkan', function () {
        $campaign = Campaign::factory()->create(['name' => 'Launching Serum']);
        $serum = Product::factory()->create(['name' => 'Serum', 'category' => 'Skincare']);
        $earbuds = Product::factory()->create(['name' => 'Earbuds', 'category' => 'Gadget']);

        $active = Collaboration::factory()->create(['campaign_id' => $campaign->id, 'agreement_date' => '2026-12-01']);
        $other = Collaboration::factory()->create(['agreement_date' => '2026-11-01']);
        $cancelled = Collaboration::factory()->status(CollaborationStatus::Cancelled)->create(['campaign_id' => $campaign->id]);

        ProductAllocation::factory()->create(['collaboration_id' => $active->id, 'product_id' => $serum->id, 'quantity' => 2, 'unit_value' => 100000]);
        ProductAllocation::factory()->create(['collaboration_id' => $other->id, 'product_id' => $serum->id, 'quantity' => 1, 'unit_value' => 100000]);
        ProductAllocation::factory()->create(['collaboration_id' => $active->id, 'product_id' => $earbuds->id, 'quantity' => 1, 'unit_value' => 500000]);
        ProductAllocation::factory()->create(['collaboration_id' => $cancelled->id, 'product_id' => $earbuds->id, 'quantity' => 9, 'unit_value' => 500000]);

        $this->actingAs(userWithRole(Role::Finance))->get('/app/produk/alokasi')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('internal/produk/alokasi')
            ->where('totals.total_value', 800000)
            ->where('totals.quantity', 4)
            ->where('totals.collaborations', 2)
            ->has('rows.data', 2)
            ->where('rows.data.0.name', 'Earbuds')
            ->where('rows.data.1.quantity', 3));

        $this->actingAs($this->admin)->get('/app/produk/alokasi?per=campaign')->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 2)
            ->where('rows.data.0.name', 'Launching Serum')
            ->where('rows.data.0.total_value', 700000)
            ->where('rows.data.1.ulid', null));

        $this->actingAs($this->admin)->get('/app/produk/alokasi?dari=2026-11-15&sampai=2026-12-31')
            ->assertInertia(fn (Assert $page) => $page->where('totals.total_value', 700000));

        $this->actingAs($this->admin)->get('/app/produk/alokasi?kategori=Skincare')
            ->assertInertia(fn (Assert $page) => $page->where('totals.total_value', 300000));

        $this->actingAs($this->admin)->get("/app/campaign/{$campaign->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('summary.barter_value', 700000));
    });

    test('tanggal akhir tidak boleh sebelum tanggal awal', function () {
        $this->actingAs($this->admin)
            ->get('/app/produk/alokasi?dari=2026-12-10&sampai=2026-12-01')
            ->assertSessionHasErrors('sampai');
    });
});
