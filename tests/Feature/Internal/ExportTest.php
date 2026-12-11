<?php

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Export\Exporter;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Activitylog\Models\Activity;

/*
| Export laporan (FR-DAT-03..06): XLSX/CSV mengikuti filter aktif, kolom rekening
| & NPWP hanya untuk Admin/Finance, maksimal sekian baris, dan tercatat di log.
*/

/**
 * @return list<list<mixed>>
 */
function xlsxRows(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->streamedContent());

    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
        break;
    }
    $reader->close();
    unlink($path);

    return $rows;
}

/**
 * @return list<list<string>>
 */
function csvRows(TestResponse $response): array
{
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $response->streamedContent());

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

it('mengekspor rekap kerja sama ke XLSX sesuai filter dan mencatatnya', function () {
    $mine = Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['agreement_date' => now()->toDateString()]);
    Collaboration::factory()->status(CollaborationStatus::Completed)->create(['agreement_date' => now()->toDateString()]);
    $admin = userWithRole(Role::Admin);

    $response = $this->actingAs($admin)
        ->get("/app/laporan/kerja-sama/export?format=xlsx&pic={$mine->pic_user_id}")
        ->assertOk()
        ->assertDownload();

    expect($response->headers->get('content-disposition'))->toContain('rekap-kerja-sama-');

    $rows = xlsxRows($response);
    expect($rows)->toHaveCount(2)
        ->and($rows[0][0])->toBe('No. referensi')
        ->and($rows[1][0])->toBe($mine->reference_no)
        ->and($rows[1][6])->toBe('Berjalan')
        ->and($rows[1][7])->toBeInstanceOf(DateTimeInterface::class);

    $log = Activity::query()->where('log_name', ActivityRecorder::LOG_EXPORT)->sole();
    expect($log->causer_id)->toBe($admin->id)
        ->and($log->description)->toBe('Export Rekap kerja sama')
        ->and($log->properties['rows'])->toBe(1)
        ->and($log->properties['format'])->toBe('xlsx')
        ->and($log->properties['filters'])->toHaveKeys(['Periode', 'PIC']);
});

it('mengekspor CSV dan menetralkan teks yang bisa dibaca sebagai rumus', function () {
    $talent = Talent::factory()->create(['name' => '=HYPERLINK("http://contoh.test")']);
    Collaboration::factory()->create(['talent_id' => $talent->id, 'agreement_date' => now()->toDateString()]);

    $response = $this->actingAs(userWithRole(Role::Management))
        ->get('/app/laporan/kerja-sama/export?format=csv')
        ->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/csv');
    $rows = csvRows($response);
    expect($rows[0][1])->toBe('Talent')
        ->and($rows[1][1])->toBe("'=HYPERLINK(\"http://contoh.test\")");
});

it('hanya menyertakan rekening dan NPWP untuk Admin dan Finance', function () {
    $talent = Talent::factory()->create(['npwp' => '12.345.678.9-012.345']);
    PaymentRequest::factory()->terms([1_000_000])->create([
        'collaboration_id' => Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['talent_id' => $talent->id])->id,
        'bank_account_number' => '9876543210',
    ]);

    $finance = csvRows($this->actingAs(userWithRole(Role::Finance))->get('/app/laporan/pembayaran/export?format=csv'));
    expect($finance[0])->toContain('No. rekening', 'NPWP talent')
        ->and($finance[1])->toContain('9876543210', '12.345.678.9-012.345');

    $management = csvRows($this->actingAs(userWithRole(Role::Management))->get('/app/laporan/pembayaran/export?format=csv'));
    expect($management[0])->not->toContain('No. rekening')
        ->and($management[0])->not->toContain('NPWP talent')
        ->and(implode(',', $management[1]))->not->toContain('9876543210');
});

it('menolak export yang melebihi batas baris dan meminta filter dipersempit', function () {
    app()->instance(Exporter::class, new Exporter(app(ActivityRecorder::class), maxRows: 2));
    Collaboration::factory()->count(3)->create(['agreement_date' => now()->toDateString()]);

    $this->actingAs(userWithRole(Role::Admin))
        ->from('/app/laporan/kerja-sama')
        ->get('/app/laporan/kerja-sama/export')
        ->assertRedirect('/app/laporan/kerja-sama')
        ->assertSessionHas('error', fn (string $message) => str_contains($message, '3 baris') && str_contains($message, 'Persempit filter'));

    expect(Activity::query()->where('log_name', ActivityRecorder::LOG_EXPORT)->exists())->toBeFalse();
});

it('mengekspor setiap laporan tanpa error', function (string $jenis, Role $role) {
    Collaboration::factory()->status(CollaborationStatus::InProgress)->create(['agreement_date' => now()->toDateString()]);

    $rows = xlsxRows($this->actingAs(userWithRole($role))->get("/app/laporan/{$jenis}/export")->assertOk());

    expect($rows)->not->toBeEmpty();
})->with([
    ['kerja-sama', Role::Admin],
    ['produk-barter', Role::Finance],
    ['pengiriman', Role::Admin],
    ['konten', Role::Management],
    ['pembayaran', Role::Finance],
    ['campaign', Role::Management],
    ['portal-talent', Role::Admin],
]);
