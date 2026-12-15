<?php

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->instagram = Platform::create(['name' => 'Instagram', 'code' => 'instagram']);
    $this->nadia = Talent::factory()->create(['name' => 'Nadia Kusuma', 'email' => 'nadia@contoh.test', 'phone' => '081234567890']);
    $this->nadia->socialAccounts()->create(['platform_id' => $this->instagram->id, 'username' => 'nadiaskincare']);
    $this->other = Talent::factory()->create(['name' => 'Bima Santoso', 'email' => 'bima@contoh.test', 'phone' => '082199990000']);
});

function searchAs(Role $role, string $q)
{
    return test()->actingAs(userWithRole($role))->getJson(route('internal.cari', ['q' => $q]));
}

it('mencari talent berdasarkan nama, username, email, dan telepon', function (string $q) {
    searchAs(Role::Admin, $q)
        ->assertOk()
        ->assertJsonCount(1, 'talents')
        ->assertJsonPath('talents.0.name', 'Nadia Kusuma')
        ->assertJsonPath('talents.0.detail', '@nadiaskincare · Instagram');
})->with([
    'nama' => 'nadia',
    'username dengan @' => '@nadiaskin',
    'email' => 'nadia@contoh',
    'telepon 08' => '0812345',
    'telepon 62' => '62812345',
]);

it('mencari kerja sama berdasarkan nomor referensi dan nama talent', function () {
    $collaboration = Collaboration::factory()->create(['talent_id' => $this->nadia->id]);
    Collaboration::factory()->create(['talent_id' => $this->other->id]);

    searchAs(Role::Admin, $collaboration->reference_no)
        ->assertJsonCount(1, 'collaborations')
        ->assertJsonPath('collaborations.0.ulid', $collaboration->ulid)
        ->assertJsonPath('collaborations.0.talent', 'Nadia Kusuma');

    searchAs(Role::Admin, 'kusuma')->assertJsonCount(1, 'collaborations');
});

it('mengembalikan kosong untuk kata kunci kurang dari 2 huruf', function () {
    searchAs(Role::Admin, 'n')
        ->assertOk()
        ->assertExactJson(['talents' => [], 'collaborations' => []]);
});

it('membatasi 5 hasil per kelompok', function () {
    Talent::factory()->count(7)->create(['name' => 'Nadia Lain']);

    searchAs(Role::Admin, 'nadia')->assertJsonCount(5, 'talents');
});

it('Finance hanya menemukan kerja sama yang punya pengajuan', function () {
    $withPayment = Collaboration::factory()->create(['talent_id' => $this->nadia->id]);
    PaymentRequest::factory()->create(['collaboration_id' => $withPayment->id]);
    Collaboration::factory()->create(['talent_id' => $this->nadia->id]);

    $response = searchAs(Role::Finance, 'nadia')->assertJsonCount(1, 'collaborations');
    expect($response->json('collaborations.0.ulid'))->toBe($withPayment->ulid);
});

it('tidak mengembalikan kelompok yang tidak boleh dilihat', function () {
    $user = userWithRole(Role::Management);
    $user->roles->first()->revokePermissionTo('collaborations.view');
    app()->forgetInstance(PermissionRegistrar::class);

    $this->actingAs($user->fresh())
        ->getJson(route('internal.cari', ['q' => 'nadia']))
        ->assertJsonPath('collaborations', null)
        ->assertJsonCount(1, 'talents');
});

it('tidak mencari berdasarkan NPWP atau rekening', function () {
    $this->nadia->forceFill(['npwp' => '445566778899001', 'bank_account_number' => '9988776655'])->save();

    searchAs(Role::Admin, '9988776655')->assertJsonCount(0, 'talents');
    searchAs(Role::Admin, '4455667788')->assertJsonCount(0, 'talents');
});

it('menolak talent dari portal', function () {
    $this->actingAs(userWithRole(Role::Talent))
        ->getJson(route('internal.cari', ['q' => 'nadia']))
        ->assertForbidden();
});
