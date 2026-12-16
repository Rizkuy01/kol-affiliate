<?php

use App\Console\Commands\ResetForGolive;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\Courier;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\Product;
use App\Domain\Setting\GoLive;
use App\Domain\Setting\Models\Setting;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Domain\User\Notifications\ResetPasswordNotification;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');
    Storage::fake('public');
    app()['env'] = 'staging';
    $this->seed(MasterDataSeeder::class);

    $this->usersFile = storage_path('app/'.ResetForGolive::USERS_FILE);
    File::put($this->usersFile, json_encode([
        ['name' => 'Rani Superadmin', 'email' => 'Rani@Perusahaan.co.id', 'role' => 'superadmin'],
        ['name' => 'Dodi Admin', 'email' => 'dodi@perusahaan.co.id', 'role' => 'admin'],
        ['name' => 'Sari Finance', 'email' => 'sari@perusahaan.co.id', 'role' => 'finance'],
    ]));

    // Data UAT.
    userWithRole(Role::Admin, ['email' => 'admin@kol.test']);
    userWithRole(Role::Talent);
    PaymentRequest::factory()->terms([1_000_000])->create();
    Product::create(['sku' => 'UJI-1', 'name' => 'Produk uji', 'category' => 'Uji', 'reference_value' => 1000, 'is_active' => true]);
    Storage::disk('local')->put('talent/abc/ktp.jpg', 'x');
    Storage::disk('public')->put('products/abc/1.jpg', 'x');
    Setting::create(['key' => 'shipment_stuck_days', 'value' => '5']);
    RoleModel::findByName('finance')->givePermissionTo('reports.operational');
});

afterEach(fn () => File::delete($this->usersFile));

it('mengosongkan data UAT dan mempertahankan master data, hak akses, dan setelan', function () {
    $couriers = Courier::count();

    $this->artisan('app:reset-for-golive')
        ->expectsQuestion('Ketik RESET untuk melanjutkan', 'RESET')
        ->expectsOutputToContain('3 akun internal dibuat ulang')
        ->assertSuccessful();

    expect(Talent::withTrashed()->count())->toBe(0)
        ->and(Collaboration::count())->toBe(0)
        ->and(PaymentRequest::count())->toBe(0)
        ->and(Product::count())->toBe(0)
        // Riwayat lama hilang; yang tersisa hanya log pembuatan akun internal baru.
        ->and(Activity::query()->where('subject_type', '!=', (new User)->getMorphClass())->count())->toBe(0)
        ->and(Courier::count())->toBe($couriers)
        ->and(Setting::query()->where('key', 'shipment_stuck_days')->value('value'))->toBe('5')
        ->and(RoleModel::findByName('finance')->hasPermissionTo('reports.operational'))->toBeTrue();

    Storage::disk('local')->assertMissing('talent/abc/ktp.jpg');
    Storage::disk('public')->assertMissing('products/abc/1.jpg');
});

it('membuat ulang akun internal asli dan mengirim email atur password', function () {
    $this->artisan('app:reset-for-golive', ['--force' => true])->assertSuccessful();

    expect(User::pluck('email')->sort()->values()->all())->toBe(['dodi@perusahaan.co.id', 'rani@perusahaan.co.id', 'sari@perusahaan.co.id']);
    $rani = User::firstWhere('email', 'rani@perusahaan.co.id');
    expect($rani->hasRole('superadmin'))->toBeTrue()
        ->and(User::firstWhere('email', 'sari@perusahaan.co.id')->hasRole('finance'))->toBeTrue();

    Notification::assertSentTo($rani, ResetPasswordNotification::class);
});

it('dapat mempertahankan master produk', function () {
    $this->artisan('app:reset-for-golive', ['--force' => true, '--pertahankan-produk' => true])->assertSuccessful();

    expect(Product::count())->toBe(1);
    Storage::disk('public')->assertExists('products/abc/1.jpg');
});

it('menolak tanpa konfirmasi RESET', function () {
    $this->artisan('app:reset-for-golive')
        ->expectsQuestion('Ketik RESET untuk melanjutkan', 'reset')
        ->assertFailed();

    expect(Talent::count())->toBeGreaterThan(0);
});

it('menolak setelah go-live ditandai', function () {
    $this->artisan('app:tandai-golive', ['--force' => true])->assertSuccessful();
    expect(GoLive::completed())->toBeTrue();

    $this->artisan('app:reset-for-golive', ['--force' => true])
        ->expectsOutputToContain('Reset ditolak')
        ->assertFailed();
    expect(Talent::count())->toBeGreaterThan(0);
});

it('menolak di lokal', function () {
    app()['env'] = 'local';

    $this->artisan('app:reset-for-golive', ['--force' => true])->assertFailed();
    expect(Talent::count())->toBeGreaterThan(0);
});

it('menolak daftar akun tanpa Superadmin atau dengan role talent', function (array $users) {
    File::put($this->usersFile, json_encode($users));

    $this->artisan('app:reset-for-golive', ['--force' => true])->assertFailed();
    expect(Talent::count())->toBeGreaterThan(0);
})->with([
    'tanpa superadmin' => [[['name' => 'A', 'email' => 'a@x.id', 'role' => 'admin']]],
    'role talent' => [[['name' => 'S', 'email' => 's@x.id', 'role' => 'superadmin'], ['name' => 'T', 'email' => 't@x.id', 'role' => 'talent']]],
]);
