<?php

use App\Domain\User\Enums\Role;
use App\Domain\User\Permissions;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

/*
| Pengaturan → Hak akses: Superadmin mengatur permission per role. Aturan pengaman
| (khusus Superadmin, BRL-17, BRL-09) dan ketergantungan diperiksa di server.
*/

/**
 * Matriks hak akses saat ini untuk semua role yang dapat diatur.
 *
 * @return array<string, list<string>>
 */
function currentMatrix(): array
{
    return collect(Permissions::configurableRoles())->mapWithKeys(fn (Role $role) => [
        $role->value => array_values(array_intersect(
            Permissions::configurable(),
            RoleModel::findByName($role->value)->permissions()->pluck('name')->all(),
        )),
    ])->all();
}

/**
 * @param  array<string, list<string>>  $matrix
 */
function saveMatrix(array $matrix, ?Role $as = null)
{
    return test()->actingAs(userWithRole($as ?? Role::Superadmin))
        ->from(route('internal.pengaturan.hak-akses.index'))
        ->put(route('internal.pengaturan.hak-akses.update'), ['matrix' => $matrix]);
}

test('matriks default memenuhi semua aturan pengaman dan ketergantungan', function (Role $role) {
    $defaults = Permissions::defaultsFor($role);

    expect(Permissions::violations($role, $defaults))->toBe([])
        ->and(array_diff(Permissions::withRequirements($defaults), $defaults))->toBe([]);
})->with(Permissions::configurableRoles());

test('semua permission terdaftar di halaman kecuali akses portal', function () {
    expect(Permissions::configurable())->toEqualCanonicalizing(array_diff(Permissions::all(), [Permissions::PORTAL]));
});

test('Superadmin dapat membuka halaman hak akses', function () {
    $this->actingAs(userWithRole(Role::Superadmin))
        ->get(route('internal.pengaturan.hak-akses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/pengaturan/hak-akses')
            ->has('roles', 4)
            ->where('roles.0.value', 'superadmin')
            ->where('matrix.finance', fn ($p) => collect($p)->contains('payments.mark_paid'))
            ->where('groups.0.label', 'Talent')
            ->has('activities'));
});

test('role selain Superadmin tidak dapat membuka atau menyimpan hak akses', function (Role $role) {
    $user = userWithRole($role);

    $this->actingAs($user)->get(route('internal.pengaturan.hak-akses.index'))->assertForbidden();
    $this->actingAs($user)->put(route('internal.pengaturan.hak-akses.update'), ['matrix' => currentMatrix()])->assertForbidden();
    $this->actingAs($user)->post(route('internal.pengaturan.hak-akses.reset', 'finance'))->assertForbidden();
})->with([Role::Admin, Role::Finance, Role::Management]);

test('menyimpan matriks langsung berlaku untuk pengguna di role itu', function () {
    $management = userWithRole(Role::Management);
    expect($management->can('shipments.view'))->toBeTrue();

    $matrix = currentMatrix();
    $matrix['management'] = array_values(array_diff($matrix['management'], ['shipments.view']));

    saveMatrix($matrix)->assertSessionHasNoErrors()->assertSessionHas('success', 'Hak akses 1 role disimpan.');

    $management->refresh();
    expect($management->can('shipments.view'))->toBeFalse();

    // Route ikut menolak dan menu tidak lagi menerima permission tersebut.
    $this->actingAs($management)->get(route('internal.pengiriman.index'))->assertForbidden();
    $this->actingAs($management)->get(route('internal.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.permissions', fn ($p) => ! collect($p)->contains('shipments.view')));
});

test('menyimpan tanpa perubahan tidak mencatat apa pun', function () {
    saveMatrix(currentMatrix())->assertSessionHas('success', 'Tidak ada perubahan hak akses.');

    expect(Activity::query()->where('event', 'permissions_updated')->count())->toBe(0);
});

test('hak yang wajib ikut ditambahkan otomatis', function () {
    $matrix = currentMatrix();
    $matrix['management'] = ['payments.add_note'];

    saveMatrix($matrix)->assertSessionHasNoErrors();

    expect(currentMatrix()['management'])->toEqualCanonicalizing(['payments.add_note', 'payments.view']);
});

test('Kelola pengguna dan Atur hak akses tidak dapat dicabut dari Superadmin', function (string $permission) {
    $matrix = currentMatrix();
    $matrix['superadmin'] = array_values(array_diff($matrix['superadmin'], [$permission]));

    saveMatrix($matrix)->assertSessionHasErrors('matrix.superadmin');

    expect(userWithRole(Role::Superadmin)->can($permission))->toBeTrue();
})->with(['users.manage', 'roles.manage', 'settings.manage']);

test('hak khusus Superadmin tidak dapat diberikan ke role lain', function (string $permission) {
    $matrix = currentMatrix();
    $matrix['admin'][] = $permission;

    saveMatrix($matrix)->assertSessionHasErrors('matrix.admin');

    expect(userWithRole(Role::Admin)->can($permission))->toBeFalse();
})->with(Permissions::SUPERADMIN_ONLY);

test('Superadmin tidak dapat diberi akses data sensitif atau tandai dibayar (BRL-17)', function (string $permission) {
    $matrix = currentMatrix();
    $matrix['superadmin'][] = $permission;
    // Tandai dibayar juga bentrok dengan Buat pengajuan; cabut agar yang diuji hanya BRL-17.
    $matrix['superadmin'] = array_values(array_diff($matrix['superadmin'], ['payments.create']));

    saveMatrix($matrix)->assertSessionHasErrors('matrix.superadmin');
    expect(session('errors')->first('matrix.superadmin'))->toContain('BRL-17');

    expect(userWithRole(Role::Superadmin)->can($permission))->toBeFalse();
})->with(Permissions::SUPERADMIN_FORBIDDEN);

test('Buat pengajuan dan Tandai dibayar tidak boleh dimiliki satu role (BRL-09)', function () {
    $matrix = currentMatrix();
    $matrix['finance'][] = 'payments.create';

    saveMatrix($matrix)->assertSessionHasErrors('matrix.finance');
    expect(session('errors')->first('matrix.finance'))->toContain('BRL-09');

    expect(userWithRole(Role::Finance)->can('payments.create'))->toBeFalse();
});

test('satu role yang melanggar membatalkan seluruh penyimpanan', function () {
    $matrix = currentMatrix();
    $matrix['management'] = array_values(array_diff($matrix['management'], ['export.data']));
    $matrix['finance'][] = 'payments.create';

    saveMatrix($matrix)->assertSessionHasErrors('matrix.finance');

    expect(userWithRole(Role::Management)->can('export.data'))->toBeTrue();
});

test('role Talent dan permission tak dikenal ditolak', function () {
    saveMatrix([...currentMatrix(), 'talent' => []])->assertStatus(422);

    $matrix = currentMatrix();
    $matrix['admin'][] = 'portal.access';
    saveMatrix($matrix)->assertSessionHasErrors();

    expect(userWithRole(Role::Admin)->can('portal.access'))->toBeFalse();
});

test('perubahan tercatat di log aktivitas dan tampil di halaman', function () {
    $matrix = currentMatrix();
    $matrix['finance'][] = 'reports.operational';
    $matrix['finance'] = array_values(array_diff($matrix['finance'], ['export.data']));

    saveMatrix($matrix)->assertSessionHasNoErrors();

    $activity = Activity::query()->where('event', 'permissions_updated')->sole();
    expect($activity->description)->toBe('Hak akses Finance diubah')
        ->and($activity->properties['attributes'])->toBe([
            'Ditambahkan' => ['Laporan operasional'],
            'Dicabut' => ['Export data'],
        ]);

    $this->actingAs(userWithRole(Role::Superadmin))
        ->get(route('internal.pengaturan.hak-akses.index'))
        ->assertInertia(fn (Assert $page) => $page->where('activities.0.description', 'Hak akses Finance diubah'));
});

test('kembalikan ke default memulihkan matriks bawaan role', function () {
    $matrix = currentMatrix();
    $matrix['management'] = ['master.view'];
    saveMatrix($matrix)->assertSessionHasNoErrors();

    $this->actingAs(userWithRole(Role::Superadmin))
        ->post(route('internal.pengaturan.hak-akses.reset', 'management'))
        ->assertSessionHas('success', 'Hak akses Management dikembalikan ke default.');

    expect(currentMatrix()['management'])->toEqualCanonicalizing(Permissions::defaultsFor(Role::Management));
    expect(Activity::query()->where('description', 'Hak akses Management dikembalikan ke default')->exists())->toBeTrue();
});

test('kembalikan ke default untuk role Talent tidak tersedia', function () {
    $this->actingAs(userWithRole(Role::Superadmin))
        ->post(route('internal.pengaturan.hak-akses.reset', 'talent'))
        ->assertNotFound();
});

test('menjalankan ulang seeder tidak menimpa hak akses yang sudah diatur', function () {
    $matrix = currentMatrix();
    $matrix['management'] = array_values(array_diff($matrix['management'], ['export.data']));
    saveMatrix($matrix)->assertSessionHasNoErrors();

    $this->seed(RolePermissionSeeder::class);

    expect(userWithRole(Role::Management)->can('export.data'))->toBeFalse();
});

test('tanpa hak Export data, route export ditolak dan tombol tidak tampil', function () {
    $matrix = currentMatrix();
    $matrix['management'] = array_values(array_diff($matrix['management'], ['export.data']));
    saveMatrix($matrix)->assertSessionHasNoErrors();

    $management = userWithRole(Role::Management);

    $this->actingAs($management)->get(route('internal.talent.export', ['format' => 'csv']))->assertForbidden();
    $this->actingAs($management)->get(route('internal.laporan.kerja-sama.export', ['format' => 'csv']))->assertForbidden();
    $this->actingAs($management)->get(route('internal.keuangan.termin.export', ['format' => 'csv']))->assertForbidden();
    // Halaman daftar tetap terbuka.
    $this->actingAs($management)->get(route('internal.talent.index'))->assertOk();
});
