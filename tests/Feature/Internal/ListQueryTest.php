<?php

use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->superadmin = userWithRole(Role::Superadmin);
});

describe('jumlah baris per halaman', function () {
    test('default 10 baris dan dapat dipilih 10, 25, atau 50', function (?int $requested, int $expected) {
        Talent::factory()->count(30)->create();

        $url = '/app/talent'.($requested ? "?per_page={$requested}" : '');

        $this->actingAs($this->superadmin)->get($url)
            ->assertInertia(fn (Assert $page) => $page
                ->where('talents.per_page', $expected)
                ->count('talents.data', min($expected, 30))
            );
    })->with([
        'default' => [null, 10],
        '25' => [25, 25],
        '50' => [50, 50],
        'nilai lain diabaikan' => [7, 10],
    ]);

    test('per_page ikut di tautan halaman berikutnya', function () {
        Talent::factory()->count(30)->create();

        $this->actingAs($this->superadmin)->get('/app/talent?per_page=25')
            ->assertInertia(fn (Assert $page) => $page
                ->where('talents.last_page', 2)
                ->where('talents.links.2.url', fn (string $url) => str_contains($url, 'per_page=25'))
            );
    });

    test('berlaku juga untuk pengguna dan master data', function () {
        $this->actingAs($this->superadmin)->get('/app/pengaturan/pengguna?per_page=50')
            ->assertInertia(fn (Assert $page) => $page->where('users.per_page', 50));

        $this->actingAs($this->superadmin)->get('/app/pengaturan/master/niche?per_page=25')
            ->assertInertia(fn (Assert $page) => $page->where('rows.per_page', 25));
    });
});

describe('pencarian global', function () {
    test('talent dicari di seluruh data, termasuk niche, platform, tipe, dan status', function (string $term, string $expected) {
        $tiktok = Platform::create(['name' => 'TikTok', 'code' => 'tiktok']);
        $gaming = Niche::create(['name' => 'Gaming', 'code' => 'gaming']);

        // Data pengisi agar target berada di luar halaman pertama.
        Talent::factory()->count(15)->create(['name' => 'Pengisi', 'status' => TalentStatus::Active, 'is_kol' => true, 'is_affiliate' => false]);

        $target = Talent::factory()->create(['name' => 'Zara Target', 'status' => TalentStatus::Prospect, 'is_kol' => false, 'is_affiliate' => true]);
        $target->niches()->attach($gaming);
        $target->socialAccounts()->create(['platform_id' => $tiktok->id, 'username' => 'zarazara']);

        $this->actingAs($this->superadmin)->get('/app/talent?cari='.urlencode($term))
            ->assertInertia(fn (Assert $page) => $page
                ->where('talents.total', 1)
                ->where('talents.data.0.name', $expected)
            );
    })->with([
        'niche' => ['gaming', 'Zara Target'],
        'platform' => ['tiktok', 'Zara Target'],
        'status' => ['prospek', 'Zara Target'],
        'tipe' => ['affiliate', 'Zara Target'],
    ]);

    test('pengguna dicari berdasarkan role dan status', function () {
        userWithRole(Role::Finance, ['name' => 'Fina Keuangan']);
        userWithRole(Role::Admin, ['name' => 'Adi Nonaktif', 'is_active' => false]);

        $this->actingAs($this->superadmin)->get('/app/pengaturan/pengguna?cari=finance')
            ->assertInertia(fn (Assert $page) => $page->where('users.total', 1)->where('users.data.0.name', 'Fina Keuangan'));

        $this->actingAs($this->superadmin)->get('/app/pengaturan/pengguna?cari=nonaktif')
            ->assertInertia(fn (Assert $page) => $page->where('users.total', 1)->where('users.data.0.name', 'Adi Nonaktif'));
    });

    test('master data dicari di semua kolom yang tampil', function () {
        Courier::create(['name' => 'JNE', 'code' => 'jne', 'tracking_url_template' => 'https://jne.co.id/lacak/{resi}']);
        Courier::create(['name' => 'Lainnya', 'code' => 'lain', 'is_active' => false]);

        $this->actingAs($this->superadmin)->get('/app/pengaturan/master/ekspedisi?cari=jne.co.id')
            ->assertInertia(fn (Assert $page) => $page->where('rows.total', 1)->where('rows.data.0.code', 'jne'));

        $this->actingAs($this->superadmin)->get('/app/pengaturan/master/ekspedisi?cari=nonaktif')
            ->assertInertia(fn (Assert $page) => $page->where('rows.total', 1)->where('rows.data.0.code', 'lain'));
    });
});
