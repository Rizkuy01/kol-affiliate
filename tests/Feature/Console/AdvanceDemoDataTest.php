<?php

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\User\Enums\Role;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RealisticDemoSeeder;

beforeEach(function () {
    $this->seed(MasterDataSeeder::class);
    userWithRole(Role::Admin, ['email' => 'admin@kol.test']);
    userWithRole(Role::Finance, ['email' => 'finance@kol.test']);
});

it('tidak melakukan apa-apa bila DEMO_MODE mati', function () {
    config(['app.demo_mode' => false]);

    $this->artisan('app:demo-tick')->expectsOutputToContain('DEMO_MODE=false')->assertSuccessful();
});

it('selalu menolak di production', function () {
    config(['app.demo_mode' => true]);
    app()['env'] = 'production';

    $this->artisan('app:demo-tick')->assertFailed();
});

it('memajukan data demo lewat action aplikasi', function () {
    $this->seed(RealisticDemoSeeder::class);
    config(['app.demo_mode' => true]);

    $inTransit = Shipment::query()->where('status', ShipmentStatus::InTransit->value)->count();
    $paid = PaymentTerm::query()->where('status', PaymentTermStatus::Paid->value)->count();
    $collaborations = Collaboration::query()->count();

    // Besok pagi: proses yang sedang berjalan sebagian maju.
    $this->travel(1)->days();
    $this->artisan('app:demo-tick')->expectsOutputToContain('Data demo dimajukan.')->assertSuccessful();

    expect(Shipment::query()->where('status', ShipmentStatus::InTransit->value)->count())->toBeLessThanOrEqual($inTransit)
        ->and(PaymentTerm::query()->where('status', PaymentTermStatus::Paid->value)->count())->toBeGreaterThanOrEqual($paid)
        ->and(Collaboration::query()->count())->toBeGreaterThan($collaborations);
});
