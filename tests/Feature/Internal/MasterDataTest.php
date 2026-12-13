<?php

use App\Domain\MasterData\Enums\MasterDataType;
use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\MasterData\Models\Platform;
use App\Domain\User\Enums\Role;
use Database\Seeders\MasterDataSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->superadmin = userWithRole(Role::Superadmin);
});

describe('akses', function () {
    test('/app/pengaturan/master diarahkan ke jenis pertama', function () {
        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/master')
            ->assertRedirect('/app/pengaturan/master/ekspedisi');
    });

    test('setiap jenis master data dapat dibuka', function (MasterDataType $jenis) {
        $this->actingAs($this->superadmin)
            ->get("/app/pengaturan/master/{$jenis->value}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('internal/pengaturan/master/index')
                ->where('jenis.value', $jenis->value)
                ->where('canManage', true));
    })->with(MasterDataType::cases());

    test('jenis yang tidak dikenal menghasilkan 404', function () {
        $this->actingAs($this->superadmin)->get('/app/pengaturan/master/produk')->assertNotFound();
    });

    test('role dengan master.view dapat melihat tetapi tidak dapat mengubah', function (Role $role) {
        $user = userWithRole($role);
        $platform = Platform::create(['name' => 'Instagram', 'code' => 'instagram']);

        $this->actingAs($user)
            ->get('/app/pengaturan/master/platform')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManage', false));

        $this->actingAs($user)->post('/app/pengaturan/master/platform', ['name' => 'X', 'code' => 'x'])->assertForbidden();
        $this->actingAs($user)->put("/app/pengaturan/master/platform/{$platform->id}", ['name' => 'Y', 'code' => 'y'])->assertForbidden();
        $this->actingAs($user)->patch("/app/pengaturan/master/platform/{$platform->id}/status")->assertForbidden();

        expect($platform->fresh()->name)->toBe('Instagram');
    })->with([Role::Admin, Role::Finance, Role::Management]);

    test('talent tidak dapat membuka master data', function () {
        $this->actingAs(userWithRole(Role::Talent))->get('/app/pengaturan/master/platform')->assertForbidden();
    });
});

describe('daftar', function () {
    test('daftar dapat dicari dan difilter status', function () {
        Niche::create(['name' => 'Beauty', 'code' => 'beauty']);
        Niche::create(['name' => 'Gaming', 'code' => 'gaming', 'is_active' => false]);

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/master/niche?cari=BEAU')
            ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1)->where('rows.data.0.code', 'beauty'));

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/master/niche?status=nonaktif')
            ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1)->where('rows.data.0.code', 'gaming'));
    });

    test('baris hanya berisi field yang relevan untuk jenisnya', function () {
        Courier::create(['name' => 'JNE', 'code' => 'jne']);

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/master/ekspedisi')
            ->assertInertia(fn (Assert $page) => $page
                ->where('rows.data.0', fn ($row) => array_keys($row->all()) === ['id', 'name', 'code', 'is_active', 'tracking_url_template']));
    });
});

describe('tambah dan ubah', function () {
    test('superadmin menambah platform; kode dinormalisasi ke huruf kecil', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/platform', ['name' => 'Instagram', 'code' => ' Instagram '])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        expect(Platform::where('code', 'instagram')->first())
            ->not->toBeNull()
            ->is_active->toBeTrue();
    });

    test('kode harus unik per jenis dan berformat slug', function () {
        Platform::create(['name' => 'Instagram', 'code' => 'instagram']);

        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/platform', ['name' => 'IG', 'code' => 'INSTAGRAM'])
            ->assertSessionHasErrors(['code' => 'Kode sudah digunakan.']);

        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/platform', ['name' => 'Tik Tok', 'code' => 'tik tok!'])
            ->assertSessionHasErrors('code');

        // Kode yang sama boleh dipakai di jenis lain.
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/niche', ['name' => 'Instagram', 'code' => 'instagram'])
            ->assertSessionHasNoErrors();
    });

    test('nama dan kode wajib diisi', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/niche', ['name' => '', 'code' => ''])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'code' => 'Kode wajib diisi.']);
    });

    test('superadmin mengubah data tanpa bentrok dengan kodenya sendiri', function () {
        $niche = Niche::create(['name' => 'Beauty', 'code' => 'beauty']);

        $this->actingAs($this->superadmin)
            ->put("/app/pengaturan/master/niche/{$niche->id}", ['name' => 'Beauty & Makeup', 'code' => 'beauty'])
            ->assertSessionHasNoErrors();

        expect($niche->fresh()->name)->toBe('Beauty & Makeup');
    });

    test('mengubah id yang tidak ada di jenis tersebut menghasilkan 404', function () {
        $niche = Niche::create(['name' => 'Beauty', 'code' => 'beauty']);

        $this->actingAs($this->superadmin)
            ->put('/app/pengaturan/master/platform/'.($niche->id + 100), ['name' => 'X', 'code' => 'x'])
            ->assertNotFound();
    });
});

describe('ekspedisi', function () {
    test('template URL pelacakan disimpan dan menghasilkan tautan resi (FR-SHP-04)', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/ekspedisi', [
                'name' => 'JNE',
                'code' => 'jne',
                'tracking_url_template' => 'https://ekspedisi.test/lacak?resi={awb}',
            ])
            ->assertSessionHasNoErrors();

        $courier = Courier::where('code', 'jne')->firstOrFail();

        expect($courier->trackingUrl('JP 123/45'))->toBe('https://ekspedisi.test/lacak?resi=JP%20123%2F45');
    });

    test('template URL pelacakan boleh kosong', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/ekspedisi', ['name' => 'Kurir internal', 'code' => 'kurir-internal', 'tracking_url_template' => ''])
            ->assertSessionHasNoErrors();

        expect(Courier::where('code', 'kurir-internal')->value('tracking_url_template'))->toBeNull()
            ->and(Courier::where('code', 'kurir-internal')->first()->trackingUrl('123'))->toBeNull();
    });

    test('template URL pelacakan harus URL http(s)', function (string $template) {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/ekspedisi', ['name' => 'JNE', 'code' => 'jne', 'tracking_url_template' => $template])
            ->assertSessionHasErrors('tracking_url_template');
    })->with([
        'bukan URL' => 'lacak {awb}',
        'skema lain' => 'ftp://ekspedisi.test/{awb}',
    ]);
});

test('template tanpa {awb} diterima sebagai halaman lacak resmi', function () {
    $this->actingAs(userWithRole(Role::Superadmin))
        ->post('/app/pengaturan/master/ekspedisi', ['name' => 'JNE', 'code' => 'jne', 'tracking_url_template' => 'https://www.jne.co.id/tracking-package'])
        ->assertSessionHasNoErrors();

    $courier = Courier::where('code', 'jne')->firstOrFail();
    expect($courier->trackingUrl('JNE123'))->toBe('https://www.jne.co.id/tracking-package')
        ->and($courier->trackingLinksDirectly())->toBeFalse();
});

describe('jenis pembayaran', function () {
    test('dokumen wajib disimpan sebagai daftar kategori (OI-16)', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/jenis-pembayaran', [
                'name' => 'Fee KOL',
                'code' => 'fee-kol',
                'required_document_categories' => ['invoice', 'npwp'],
            ])
            ->assertSessionHasNoErrors();

        $type = PaymentType::where('code', 'fee-kol')->firstOrFail();

        expect($type->required_document_categories)->toBe(['invoice', 'npwp'])
            ->and(array_map(fn ($c) => $c->value, $type->requiredDocuments()))->toBe(['invoice', 'npwp']);
    });

    test('kategori dokumen di luar daftar ditolak', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/jenis-pembayaran', [
                'name' => 'Fee KOL',
                'code' => 'fee-kol',
                'required_document_categories' => ['invoice', 'transfer_proof'],
            ])
            ->assertSessionHasErrors('required_document_categories.1');
    });

    test('field milik jenis lain diabaikan', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/platform', [
                'name' => 'TikTok',
                'code' => 'tiktok',
                'tracking_url_template' => 'https://x.test/{awb}',
                'required_document_categories' => ['invoice'],
            ])
            ->assertSessionHasNoErrors();

        expect(Platform::where('code', 'tiktok')->first()->getAttributes())
            ->not->toHaveKey('tracking_url_template')
            ->not->toHaveKey('required_document_categories');
    });
});

describe('status aktif', function () {
    test('superadmin menonaktifkan dan mengaktifkan kembali', function () {
        $platform = Platform::create(['name' => 'Threads', 'code' => 'threads']);

        $this->actingAs($this->superadmin)->patch("/app/pengaturan/master/platform/{$platform->id}/status")->assertSessionHas('success');
        expect($platform->fresh()->is_active)->toBeFalse()
            ->and(Platform::active()->count())->toBe(0);

        $this->actingAs($this->superadmin)->patch("/app/pengaturan/master/platform/{$platform->id}/status");
        expect($platform->fresh()->is_active)->toBeTrue();
    });

    test('tidak ada route untuk menghapus master data', function () {
        $platform = Platform::create(['name' => 'Threads', 'code' => 'threads']);

        $this->actingAs($this->superadmin)->delete("/app/pengaturan/master/platform/{$platform->id}")->assertStatus(405);
        expect(Platform::count())->toBe(1);
    });
});

describe('seeder', function () {
    test('seeder mengisi seluruh master data awal', function () {
        $this->seed(MasterDataSeeder::class);

        expect(Courier::count())->toBe(count(MasterDataSeeder::COURIERS))
            ->and(Platform::count())->toBe(count(MasterDataSeeder::PLATFORMS))
            ->and(Niche::count())->toBe(count(MasterDataSeeder::NICHES))
            ->and(PaymentType::where('code', 'fee-kol')->first()->required_document_categories)->toBe([]);
    });

    test('seeder idempoten dan tidak menimpa perubahan superadmin', function () {
        $this->seed(MasterDataSeeder::class);
        Platform::where('code', 'instagram')->update(['name' => 'Instagram (Meta)', 'is_active' => false]);

        $this->seed(MasterDataSeeder::class);

        expect(Platform::count())->toBe(count(MasterDataSeeder::PLATFORMS))
            ->and(Platform::where('code', 'instagram')->first())
            ->name->toBe('Instagram (Meta)')
            ->is_active->toBeFalse();
    });
});
