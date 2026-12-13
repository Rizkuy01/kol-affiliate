<?php

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Models\Product;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;

/*
| Export di halaman daftar (FR-DAT-03..06): mengikuti filter aktif dan batas akses,
| data sensitif hanya untuk Admin/Finance, dan tercatat di log aktivitas.
*/

/**
 * @return list<list<string>>
 */
function listCsv(TestResponse $response): array
{
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $response->assertOk()->streamedContent());

    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $content);
    rewind($stream);
    $rows = [];
    while (($row = fgetcsv($stream, escape: '')) !== false) {
        $rows[] = $row;
    }
    fclose($stream);

    return $rows;
}

it('mengekspor setiap daftar', function (string $url, Role $role, string $header) {
    $collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    Shipment::factory()->for($collaboration)->create();
    Deliverable::factory()->for($collaboration)->create();
    PaymentRequest::factory()->terms([500_000, 500_000], paid: 1)->create(['collaboration_id' => $collaboration->id]);
    Campaign::factory()->create();
    Product::factory()->create();

    $rows = listCsv($this->actingAs(userWithRole($role))->get("{$url}?format=csv"));

    expect($rows[0][0])->toBe($header)
        ->and(count($rows))->toBeGreaterThan(1);
})->with([
    'talent' => ['/app/talent/export', Role::Admin, 'Nama'],
    'campaign' => ['/app/campaign/export', Role::Management, 'Kode'],
    'kerja sama' => ['/app/collaboration/export', Role::Admin, 'No. referensi'],
    'pengiriman' => ['/app/pengiriman/export', Role::Admin, 'No. pengiriman'],
    'konten' => ['/app/konten/export', Role::Admin, 'Judul konten'],
    'pengajuan' => ['/app/keuangan/pengajuan/export', Role::Finance, 'No. pengajuan'],
    'termin' => ['/app/keuangan/termin/export', Role::Finance, 'No. pengajuan'],
    'riwayat' => ['/app/keuangan/riwayat/export', Role::Finance, 'No. pengajuan'],
    'produk' => ['/app/produk/export', Role::Admin, 'SKU'],
]);

it('mengikuti filter daftar dan mencatat export', function () {
    Talent::factory()->create(['name' => 'Aktif Satu', 'status' => TalentStatus::Active]);
    Talent::factory()->create(['name' => 'Prospek Dua', 'status' => TalentStatus::Prospect]);
    $admin = userWithRole(Role::Admin);

    $rows = listCsv($this->actingAs($admin)->get('/app/talent/export?format=csv&status=active'));

    expect(array_column(array_slice($rows, 1), 0))->toBe(['Aktif Satu']);

    $log = Activity::query()->where('log_name', ActivityRecorder::LOG_EXPORT)->sole();
    expect($log->description)->toBe('Export Daftar talent')
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->properties['rows'])->toBe(1)
        ->and($log->properties['filters'])->toBe(['Status' => 'active']);
});

it('membawa filter preset, mis. pengiriman bermasalah', function () {
    Shipment::factory()->status(ShipmentStatus::Failed)->create();
    Shipment::factory()->status(ShipmentStatus::Delivered)->create();

    $rows = listCsv($this->actingAs(userWithRole(Role::Admin))->get('/app/pengiriman/export?format=csv&masalah=1'));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][7])->toBe('Gagal kirim');
});

it('hanya menyertakan NPWP dan rekening talent untuk Admin dan Finance', function () {
    Talent::factory()->create(['npwp' => '12.345.678.9-012.345', 'bank_account_number' => '5556667778']);

    $admin = listCsv($this->actingAs(userWithRole(Role::Admin))->get('/app/talent/export?format=csv'));
    expect($admin[0])->toContain('NPWP', 'No. rekening')
        ->and($admin[1])->toContain('12.345.678.9-012.345', '5556667778');

    $management = listCsv($this->actingAs(userWithRole(Role::Management))->get('/app/talent/export?format=csv'));
    expect($management[0])->not->toContain('NPWP')
        ->and(implode(',', $management[1]))->not->toContain('5556667778');
});

it('menyembunyikan rekening pada export pengajuan untuk Management', function () {
    PaymentRequest::factory()->terms()->create(['bank_account_number' => '1112223334']);

    $rows = listCsv($this->actingAs(userWithRole(Role::Management))->get('/app/keuangan/pengajuan/export?format=csv'));

    expect($rows[0])->not->toContain('No. rekening')
        ->and(implode(',', $rows[1]))->not->toContain('1112223334');
});

it('membatasi export kerja sama Finance pada yang punya pengajuan', function () {
    $withPayment = PaymentRequest::factory()->create()->collaboration;
    Collaboration::factory()->create();

    $rows = listCsv($this->actingAs(userWithRole(Role::Finance))->get('/app/collaboration/export?format=csv'));

    expect(array_column(array_slice($rows, 1), 0))->toBe([$withPayment->reference_no]);
});

it('mengikuti permission halaman daftar', function (Role $role, string $url) {
    $this->actingAs(userWithRole($role))->get($url)->assertForbidden();
})->with([
    'Finance tidak export pengiriman' => [Role::Finance, '/app/pengiriman/export'],
    'Finance tidak export konten' => [Role::Finance, '/app/konten/export'],
    'Talent tidak export talent' => [Role::Talent, '/app/talent/export'],
]);
