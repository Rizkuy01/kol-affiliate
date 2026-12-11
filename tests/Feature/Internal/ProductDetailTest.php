<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use App\Domain\User\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = userWithRole(Role::Admin);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function productPayload(array $overrides = []): array
{
    return array_merge([
        'sku' => 'SKN-SRM-01',
        'name' => 'Serum Vitamin C',
        'category' => 'Skincare',
        'description' => "Serum pencerah.\nPakai pagi dan malam.",
        'composition' => 'Aqua, Ascorbic Acid, Niacinamide',
        'reference_value' => 189000,
    ], $overrides);
}

describe('halaman dan akses', function () {
    test('semua role internal dapat membuka detail produk', function (Role $role) {
        $product = Product::factory()->create();

        $this->actingAs(userWithRole($role))->get("/app/produk/{$product->ulid}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('internal/produk/show')
            ->where('product.ulid', $product->ulid)
            ->where('can.update', in_array($role, [Role::Admin, Role::Superadmin], true)));
    })->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

    test('hanya Admin dan Superadmin yang membuka form dan mengelola gambar', function (Role $role) {
        $product = Product::factory()->create();
        $user = userWithRole($role);

        $this->actingAs($user)->get('/app/produk/create')->assertForbidden();
        $this->actingAs($user)->get("/app/produk/{$product->ulid}/edit")->assertForbidden();
        $this->actingAs($user)->post("/app/produk/{$product->ulid}/gambar", ['images' => [UploadedFile::fake()->image('a.jpg')]])->assertForbidden();
    })->with([Role::Finance, Role::Management]);
});

describe('detail produk', function () {
    test('produk baru disimpan bersama deskripsi, komposisi, dan gambarnya', function () {
        $response = $this->actingAs($this->admin)->post('/app/produk', productPayload([
            'images' => [
                UploadedFile::fake()->image('depan.jpg', 1200, 1200),
                UploadedFile::fake()->image('belakang.png', 600, 400),
            ],
        ]));

        $product = Product::query()->firstOrFail();
        $response->assertRedirect("/app/produk/{$product->ulid}");

        expect($product->description)->toBe("Serum pencerah.\nPakai pagi dan malam.")
            ->and($product->composition)->toBe('Aqua, Ascorbic Acid, Niacinamide');

        $images = $product->images()->get();
        expect($images->pluck('original_name')->all())->toBe(['depan.jpg', 'belakang.png'])
            ->and($images->pluck('sort_order')->all())->toBe([1, 2])
            ->and($images->first()->width)->toBe(1200);

        Storage::disk('public')->assertExists($images->pluck('path')->all());
        expect($images->first()->path)->toStartWith("products/{$product->ulid}/");
    });

    test('gambar besar diperkecil hingga sisi terpanjang 2000 px', function () {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", [
            'images' => [UploadedFile::fake()->image('besar.jpg', 4000, 2000)],
        ])->assertSessionHasNoErrors();

        expect($product->images()->first())->width->toBe(2000)->height->toBe(1000);
    });

    test('tipe file selain JPG/PNG/WebP ditolak', function () {
        $this->actingAs($this->admin)->post('/app/produk', productPayload([
            'images' => [UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf')],
        ]))->assertSessionHasErrors('images.0');

        expect(Product::count())->toBe(0);
    });

    test('maksimal 10 gambar per produk', function () {
        $product = Product::factory()->create();
        $upload = fn (int $count) => $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", [
            'images' => array_map(fn (int $i) => UploadedFile::fake()->image("g{$i}.jpg", 50, 50), range(1, $count)),
        ]);

        $upload(8)->assertSessionHasNoErrors();
        $upload(3)->assertSessionHasErrors(['images' => 'Maksimal 10 gambar per produk. Sisa slot: 2.']);
        $upload(2)->assertSessionHasNoErrors();

        expect($product->images()->count())->toBe(10)
            ->and($product->images()->pluck('sort_order')->all())->toBe(range(1, 10));
    });

    test('urutan gambar dapat diubah; gambar pertama menjadi gambar utama', function () {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
        ]);
        [$a, $b, $c] = $product->images()->pluck('ulid')->all();

        $this->actingAs($this->admin)
            ->put("/app/produk/{$product->ulid}/gambar/urutan", ['order' => [$c, $a, $b]])
            ->assertSessionHasNoErrors();

        expect($product->images()->pluck('ulid')->all())->toBe([$c, $a, $b])
            ->and(Activity::query()->where('event', 'image_cover_changed')->exists())->toBeTrue();

        $this->actingAs($this->admin)
            ->put("/app/produk/{$product->ulid}/gambar/urutan", ['order' => [$a, $b]])
            ->assertSessionHasErrors('order');
    });

    test('menghapus gambar ikut menghapus file-nya', function () {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $image = $product->images()->firstOrFail();

        $this->actingAs($this->admin)->delete("/app/produk/{$product->ulid}/gambar/{$image->ulid}")->assertRedirect();

        Storage::disk('public')->assertMissing($image->path);
        expect($product->images()->count())->toBe(0)
            ->and(Activity::query()->where('event', 'image_deleted')->value('properties')['context']['file'])->toBe('a.jpg');
    });

    test('gambar produk lain tidak dapat dihapus lewat URL produk ini', function () {
        $product = Product::factory()->create();
        $other = Product::factory()->create();
        $this->actingAs($this->admin)->post("/app/produk/{$other->ulid}/gambar", ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $image = $other->images()->firstOrFail();

        $this->actingAs($this->admin)->delete("/app/produk/{$product->ulid}/gambar/{$image->ulid}")->assertNotFound();
    });

    test('menghapus produk ikut menghapus semua gambarnya', function () {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $path = $product->images()->value('path');

        $this->actingAs($this->admin)->delete("/app/produk/{$product->ulid}")->assertRedirect('/app/produk');

        Storage::disk('public')->assertMissing($path);
    });

    test('perubahan deskripsi dan harga tercatat di riwayat produk', function () {
        $product = Product::factory()->create(['sku' => 'SKN-SRM-01']);

        $this->actingAs($this->admin)
            ->put("/app/produk/{$product->ulid}", productPayload(['reference_value' => 200000]))
            ->assertRedirect("/app/produk/{$product->ulid}");

        $this->actingAs($this->admin)->get("/app/produk/{$product->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('product.composition', 'Aqua, Ascorbic Acid, Niacinamide')
            ->where('activities.0.description', 'Produk "Serum Vitamin C" diubah')
            ->where('activities.0.changes', fn ($changes) => collect($changes)->pluck('field')->contains('Harga per pcs')));
    });
});

describe('kerja sama yang memakai produk', function () {
    test('detail produk menampilkan alokasi dan ringkasan tanpa kerja sama yang dibatalkan', function () {
        $product = Product::factory()->create();
        $active = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
        $cancelled = Collaboration::factory()->status(CollaborationStatus::Cancelled)->create();
        ProductAllocation::factory()->create(['product_id' => $product->id, 'collaboration_id' => $active->id, 'quantity' => 2, 'unit_value' => 100000]);
        ProductAllocation::factory()->create(['product_id' => $product->id, 'collaboration_id' => $cancelled->id, 'quantity' => 5, 'unit_value' => 100000]);

        $this->actingAs($this->admin)->get("/app/produk/{$product->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('allocations.data', 2)
            ->where('summary.quantity', 2)
            ->where('summary.total_value', 200000)
            ->where('summary.collaborations', 1));
    });

    test('Finance tidak melihat kerja sama yang belum boleh dilihatnya', function () {
        $product = Product::factory()->create();
        ProductAllocation::factory()->create(['product_id' => $product->id]);

        $this->actingAs(userWithRole(Role::Finance))->get("/app/produk/{$product->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('allocations.data', 0));
    });

    test('daftar alokasi dipaginasi tetapi ringkasan menghitung semuanya', function () {
        $product = Product::factory()->create();
        ProductAllocation::factory()->count(12)->sequence(fn () => [
            'collaboration_id' => Collaboration::factory()->status(CollaborationStatus::InProgress)->create()->id,
        ])->create(['product_id' => $product->id, 'quantity' => 1, 'unit_value' => 50000]);

        $this->actingAs($this->admin)->get("/app/produk/{$product->ulid}")->assertInertia(fn (Assert $page) => $page
            ->has('allocations.data', 10)
            ->where('allocations.total', 12)
            ->where('summary.quantity', 12)
            ->where('summary.total_value', 600000)
            ->where('summary.collaborations', 12));

        $this->actingAs($this->admin)->get("/app/produk/{$product->ulid}?page=2")->assertInertia(fn (Assert $page) => $page
            ->has('allocations.data', 2));
    });

    test('gambar utama tampil di daftar produk dan tab Produk kerja sama', function () {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/app/produk/{$product->ulid}/gambar", ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $url = '/storage/'.$product->images()->value('path');
        $allocation = ProductAllocation::factory()->create(['product_id' => $product->id]);

        $this->actingAs($this->admin)->get('/app/produk')->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.cover_url', $url)
            ->where('products.data.0.image_count', 1));

        $this->actingAs($this->admin)->get("/app/collaboration/{$allocation->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('allocations.0.product.cover_url', $url));
    });
});
