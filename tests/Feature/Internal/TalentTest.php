<?php

use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->instagram = Platform::create(['name' => 'Instagram', 'code' => 'instagram']);
    $this->beauty = Niche::create(['name' => 'Beauty', 'code' => 'beauty']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function talentPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Nadia Kusuma',
        'email' => 'Nadia@Contoh.id',
        'phone' => '0812-8841-2209',
        'is_kol' => true,
        'is_affiliate' => false,
        'status' => 'active',
        'internal_notes' => 'Responsif, suka produk skincare.',
        'niche_ids' => [],
        'social_accounts' => [],
        'addresses' => [],
    ], $overrides);
}

describe('akses (SRS Lampiran A)', function () {
    test('semua role internal dapat melihat daftar talent', function (Role $role) {
        $this->actingAs(userWithRole($role))->get('/app/talent')->assertOk();
    })->with([Role::Superadmin, Role::Admin, Role::Finance, Role::Management]);

    test('talent tidak dapat membuka area internal', function () {
        $this->actingAs(userWithRole(Role::Talent))->get('/app/talent')->assertForbidden();
    });

    test('hanya Admin yang dapat menambah, mengubah, dan menghapus', function (Role $role) {
        $user = userWithRole($role);
        $talent = Talent::factory()->create();

        $this->actingAs($user)->get('/app/talent/create')->assertForbidden();
        $this->actingAs($user)->post('/app/talent', talentPayload())->assertForbidden();
        $this->actingAs($user)->put("/app/talent/{$talent->ulid}", talentPayload())->assertForbidden();
        $this->actingAs($user)->delete("/app/talent/{$talent->ulid}")->assertForbidden();
    })->with([Role::Superadmin, Role::Finance, Role::Management]);

    test('detail memakai ULID, bukan ID numerik', function () {
        $talent = Talent::factory()->create();

        $this->actingAs($this->admin)->get("/app/talent/{$talent->id}")->assertNotFound();
        $this->actingAs($this->admin)->get("/app/talent/{$talent->ulid}")->assertOk();
    });
});

describe('daftar (FR-TAL-01)', function () {
    test('pencarian mencakup nama, username, email, dan telepon', function (string $term) {
        $nadia = Talent::factory()->create(['name' => 'Nadia Kusuma', 'email' => 'nadia@contoh.id', 'phone' => '081288412209']);
        $nadia->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'nadiakusuma']);
        Talent::factory()->create(['name' => 'Dimas Pratama', 'email' => 'dimas@contoh.id', 'phone' => '081344209102']);

        $this->actingAs($this->admin)
            ->get('/app/talent?cari='.urlencode($term))
            ->assertInertia(fn (Assert $page) => $page
                ->has('talents.data', 1)
                ->where('talents.data.0.name', 'Nadia Kusuma'));
    })->with(['nadia', '@NadiaKusuma', 'NADIA@contoh', '0812-8841']);

    test('tab tipe KOL juga memuat talent yang sekaligus Affiliate', function () {
        Talent::factory()->create(['name' => 'Hanya KOL', 'is_kol' => true, 'is_affiliate' => false]);
        Talent::factory()->create(['name' => 'Keduanya', 'is_kol' => true, 'is_affiliate' => true]);
        Talent::factory()->create(['name' => 'Hanya Affiliate', 'is_kol' => false, 'is_affiliate' => true]);

        $names = fn (string $tipe) => collect($this->actingAs($this->admin)->get("/app/talent?tipe={$tipe}")
            ->viewData('page')['props']['talents']['data'])->pluck('name')->sort()->values()->all();

        expect($names('kol'))->toBe(['Hanya KOL', 'Keduanya'])
            ->and($names('affiliate'))->toBe(['Hanya Affiliate', 'Keduanya'])
            ->and($names('keduanya'))->toBe(['Keduanya']);
    });

    test('filter status, niche, dan platform', function () {
        $match = Talent::factory()->create(['status' => TalentStatus::Prospect]);
        $match->niches()->attach($this->beauty);
        $match->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'cocok']);
        Talent::factory()->create(['status' => TalentStatus::Prospect]);
        Talent::factory()->create(['status' => TalentStatus::Active]);

        $this->actingAs($this->admin)
            ->get("/app/talent?status=prospect&niche={$this->beauty->id}&platform={$this->instagram->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('talents.data', 1)
                ->where('talents.data.0.ulid', $match->ulid)
                ->where('summary.total', 3)
                ->where('summary.prospect', 2));
    });

    test('daftar tidak membawa data sensitif atau catatan internal', function () {
        Talent::factory()->create(['bank_account_number' => '1234567890', 'internal_notes' => 'rahasia internal']);

        $content = $this->actingAs($this->admin)->get('/app/talent')->getContent();

        expect($content)->not->toContain('1234567890')->not->toContain('rahasia internal');
    });
});

describe('simpan (FR-TAL-02)', function () {
    test('Admin menambah talent beserta niche, akun sosial, dan alamat', function () {
        $this->actingAs($this->admin)->post('/app/talent', talentPayload([
            'niche_ids' => [$this->beauty->id],
            'social_accounts' => [
                ['platform_id' => $this->instagram->id, 'username' => '@NadiaKusuma', 'url' => 'https://instagram.com/nadiakusuma', 'followers' => 96500],
            ],
            'addresses' => [
                ['label' => 'Rumah', 'recipient_name' => 'Nadia', 'phone' => '081288412209', 'address_line' => 'Jl. Melati 1', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'postal_code' => '40111'],
                ['label' => 'Kantor', 'recipient_name' => 'Nadia', 'phone' => '081288412209', 'address_line' => 'Jl. Mawar 2', 'city' => 'Bandung', 'province' => 'Jawa Barat'],
            ],
        ]))->assertRedirect();

        $talent = Talent::firstWhere('name', 'Nadia Kusuma');

        expect($talent->email)->toBe('nadia@contoh.id')
            ->and($talent->phone)->toBe('+6281288412209')
            ->and($talent->niches->pluck('id')->all())->toBe([$this->beauty->id])
            ->and($talent->socialAccounts->first()->username)->toBe('nadiakusuma')
            ->and($talent->addresses)->toHaveCount(2)
            ->and($talent->addresses->where('is_primary', true))->toHaveCount(1)
            ->and($talent->addresses->firstWhere('is_primary', true)->label)->toBe('Rumah');
    });

    test('minimal satu tipe harus dipilih', function () {
        $this->actingAs($this->admin)
            ->post('/app/talent', talentPayload(['is_kol' => false, 'is_affiliate' => false]))
            ->assertSessionHasErrors('type');
    });

    test('mengubah talent: akun yang tidak dikirim lagi dihapus, yang ada diperbarui', function () {
        $talent = Talent::factory()->create();
        $keep = $talent->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'lama']);
        $talent->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'dihapus']);

        $this->actingAs($this->admin)->put("/app/talent/{$talent->ulid}", talentPayload([
            'email' => $talent->email,
            'social_accounts' => [['id' => $keep->id, 'platform_id' => $this->instagram->id, 'username' => 'baru']],
        ]))->assertRedirect("/app/talent/{$talent->ulid}");

        $accounts = $talent->socialAccounts()->get();

        expect($accounts)->toHaveCount(1)
            ->and($accounts[0]->id)->toBe($keep->id)
            ->and($accounts[0]->username)->toBe('baru');
    });

    test('id akun milik talent lain tidak dapat diubah lewat form talent ini', function () {
        $other = Talent::factory()->create();
        $foreign = $other->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'milik-lain']);
        $talent = Talent::factory()->create();

        $this->actingAs($this->admin)->put("/app/talent/{$talent->ulid}", talentPayload([
            'social_accounts' => [['id' => $foreign->id, 'platform_id' => $this->instagram->id, 'username' => 'dibajak']],
        ]));

        expect($foreign->fresh()->username)->toBe('milik-lain');
    });

    test('perubahan akun sosial dan alamat tercatat di riwayat talent', function () {
        $talent = Talent::factory()->create();

        $this->actingAs($this->admin)->put("/app/talent/{$talent->ulid}", talentPayload([
            'name' => $talent->name,
            'email' => $talent->email,
            'niche_ids' => [$this->beauty->id],
            'social_accounts' => [['platform_id' => $this->instagram->id, 'username' => 'nadia']],
        ]));

        $descriptions = Activity::query()->whereMorphedTo('subject', $talent)->pluck('description');

        expect($descriptions)->toContain('Akun sosial "Instagram @nadia" ditambahkan')
            ->and($descriptions)->toContain('Niche diubah');
    });
});

describe('data ganda (FR-TAL-04)', function () {
    test('peringatan muncul jika email, telepon, atau platform+username sama', function (array $payload) {
        $existing = Talent::factory()->create(['name' => 'Talent Lama', 'email' => 'lama@contoh.id', 'phone' => '081200000001']);
        $existing->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'lama.sekali']);

        if (isset($payload['social_accounts'])) {
            $payload['social_accounts'][0]['platform_id'] = $this->instagram->id;
        }

        $this->actingAs($this->admin)
            ->post('/app/talent', talentPayload(['email' => null, 'phone' => null, ...$payload]))
            ->assertSessionHasErrors('duplicate');

        expect(Talent::count())->toBe(1);
    })->with([
        'email' => [['email' => 'LAMA@contoh.id']],
        'telepon' => [['phone' => '+62 812-0000-0001']],
        'username' => [['social_accounts' => [['username' => '@Lama.Sekali']]]],
    ]);

    test('Admin tetap dapat menyimpan setelah konfirmasi', function () {
        Talent::factory()->create(['email' => 'lama@contoh.id']);

        $this->actingAs($this->admin)
            ->post('/app/talent', talentPayload(['email' => 'lama@contoh.id', 'confirm_duplicate' => true]))
            ->assertSessionHasNoErrors();

        expect(Talent::count())->toBe(2);
    });
});

describe('detail (FR-TAL-03, FR-TAL-05)', function () {
    test('data sensitif hanya dikirim ke Admin dan Finance', function (Role $role, bool $visible) {
        $talent = Talent::factory()->create(['bank_account_number' => '1234567890']);

        $response = $this->actingAs(userWithRole($role))->get("/app/talent/{$talent->ulid}");

        $response->assertInertia(fn (Assert $page) => $visible
            ? $page->where('sensitive.bank_account_number', '1234567890')
            : $page->where('sensitive', null));

        if (! $visible) {
            expect($response->getContent())->not->toContain('1234567890');
        }
    })->with([
        'Admin' => [Role::Admin, true],
        'Finance' => [Role::Finance, true],
        'Superadmin' => [Role::Superadmin, false],
        'Management' => [Role::Management, false],
    ]);

    test('data rekening disimpan terenkripsi di database', function () {
        $talent = Talent::factory()->create(['bank_account_number' => '1234567890']);

        $raw = DB::table('talents')->where('id', $talent->id)->value('bank_account_number');

        expect($raw)->not->toBe('1234567890')->and($talent->fresh()->bank_account_number)->toBe('1234567890');
    });
});

describe('hapus (FR-TAL-06)', function () {
    test('menghapus talent memakai soft delete dan menonaktifkan akun portalnya', function () {
        $user = userWithRole(Role::Talent);
        $talent = $user->talent;

        $this->actingAs($this->admin)->delete("/app/talent/{$talent->ulid}")->assertRedirect('/app/talent');

        expect(Talent::withTrashed()->find($talent->id)->trashed())->toBeTrue()
            ->and($user->fresh()->is_active)->toBeFalse();

        $this->actingAs($this->admin)->get("/app/talent/{$talent->ulid}")->assertNotFound();
    });
});
