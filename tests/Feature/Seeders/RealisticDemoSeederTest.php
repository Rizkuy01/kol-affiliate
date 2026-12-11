<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Support\Facades\Mail;

it('mengisi data demo bervolume dengan relasi yang konsisten', function () {
    $this->seed(MasterDataSeeder::class);
    userWithRole(Role::Admin, ['email' => 'admin@kol.test']);
    userWithRole(Role::Finance, ['email' => 'finance@kol.test']);

    $this->seed(RealisticDemoSeeder::class);

    expect(Talent::query()->count())->toBeGreaterThan(40)
        ->and(Collaboration::query()->count())->toBeGreaterThan(40)
        ->and(Collaboration::query()->where('status', CollaborationStatus::Completed->value)->count())->toBeGreaterThan(5)
        ->and(Shipment::query()->count())->toBeGreaterThan(30)
        ->and(Deliverable::query()->count())->toBeGreaterThan(50)
        ->and(PaymentRequest::query()->count())->toBeGreaterThan(30);

    // Tidak ada data "dari masa depan" dan setiap pengiriman/konten terhubung ke kerja sama milik talentnya.
    expect(Shipment::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(Deliverable::query()->whereNotNull('published_at')->where('published_at', '>', now()->toDateString())->exists())->toBeFalse()
        ->and(Shipment::query()->whereDoesntHave('collaboration')->exists())->toBeFalse();

    Mail::assertNothingSent();

    // Dijalankan ulang tidak menggandakan data.
    $before = Collaboration::query()->count();
    $this->seed(RealisticDemoSeeder::class);
    expect(Collaboration::query()->count())->toBe($before);
});
