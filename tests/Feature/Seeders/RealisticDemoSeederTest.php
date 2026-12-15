<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Product\Models\Product;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;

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

    // Tema Little Joy: produk dari katalog tema, link konten tayang dari daftar asli.
    $theme = require database_path('seeders/data/little-joy.php');
    $urls = array_merge(...array_values($theme['content_urls']));
    $skus = array_column($theme['products'], 0);
    expect(Product::query()->whereNotIn('sku', $skus)->exists())->toBeFalse();
    $published = Deliverable::query()->whereNotNull('content_url')->whereHas('platform', fn ($q) => $q->whereIn('code', ['instagram', 'tiktok']))->pluck('content_url');
    expect($published)->not->toBeEmpty()
        ->and($published->diff($urls))->toBeEmpty();

    // Bisa diproyeksikan: campaign mendatang, deadline dan jatuh tempo sampai jauh ke depan.
    $today = now()->startOfDay();
    expect(Campaign::query()->where('start_date', '>', $today->copy()->addDays(14))->count())->toBeGreaterThanOrEqual(2)
        ->and(Deliverable::query()->whereNull('published_at')->where('deadline', '>', $today->copy()->addDays(30))->exists())->toBeTrue();
    $unpaid = PaymentTerm::query()->where('status', PaymentTermStatus::Unpaid->value)->whereNotNull('due_date')->pluck('due_date');
    expect($unpaid->contains(fn ($d) => $d->lt($today)))->toBeTrue()
        ->and($unpaid->contains(fn ($d) => $d->betweenIncluded($today, $today->copy()->addDays(7))))->toBeTrue()
        ->and($unpaid->contains(fn ($d) => $d->gt($today->copy()->addDays(30))))->toBeTrue();

    // Terasa realtime: ada aktivitas hari ini dan notifikasi tersimpan.
    expect(Activity::query()->where('created_at', '>=', $today)->exists())->toBeTrue()
        ->and(DatabaseNotification::query()->exists())->toBeTrue();

    // Dijalankan ulang tidak menggandakan data.
    $before = Collaboration::query()->count();
    $this->seed(RealisticDemoSeeder::class);
    expect(Collaboration::query()->count())->toBe($before);
});
