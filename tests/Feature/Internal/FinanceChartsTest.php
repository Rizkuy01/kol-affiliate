<?php

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Support\PaymentCharts;
use App\Domain\User\Enums\Role;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Tengah bulan agar tanggal relatif tidak melompati batas bulan.
    $this->travelTo(CarbonImmutable::parse('2026-12-13 05:00:00', 'UTC'));
    $this->finance = userWithRole(Role::Finance);
    $this->type = PaymentType::create(['name' => 'Fee KOL', 'code' => 'fee-kol', 'is_active' => true, 'required_document_categories' => []]);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
});

/**
 * @param  list<int>  $amounts
 */
function chartPayment(array $amounts, int $paid = 0, ?PaymentType $type = null, ?Collaboration $collaboration = null): PaymentRequest
{
    return PaymentRequest::factory()->terms($amounts, $paid)->create([
        'collaboration_id' => ($collaboration ?? test()->collaboration)->id,
        'payment_type_id' => ($type ?? test()->type)->id,
    ]);
}

test('pengajuan: nilai per bulan dibuat dipecah dibayar/belum, dibatalkan tidak dihitung', function () {
    chartPayment([1_000_000, 500_000], paid: 1);
    chartPayment([300_000])->forceFill(['created_at' => '2026-10-05 03:00:00'])->save();
    chartPayment([900_000])->forceFill(['created_at' => '2026-03-01 03:00:00'])->save(); // di luar 6 bulan
    PaymentRequest::factory()->terms([700_000])->cancelled()->create(['collaboration_id' => $this->collaboration->id, 'payment_type_id' => $this->type->id]);

    $this->actingAs($this->finance)->get('/app/keuangan/pengajuan')->assertInertia(fn (Assert $page) => $page
        ->has('charts.monthly', 6)
        ->where('charts.monthly.0.month', '2026-07')
        ->where('charts.monthly.3', ['month' => '2026-10', 'label' => 'Okt 2026', 'paid' => 0, 'unpaid' => 300000])
        ->where('charts.monthly.5', ['month' => '2026-12', 'label' => 'Des 2026', 'paid' => 1000000, 'unpaid' => 500000])
        ->where('charts.statuses.0', ['value' => 'unpaid', 'label' => 'Belum dibayar', 'count' => 2])
        ->where('charts.statuses.1.count', 1)
        ->where('charts.statuses.2.count', 0)
        ->where('charts.statuses.3.count', 1));
});

test('pengajuan: bulan dihitung dalam WIB', function () {
    // 30 Nov 20:00 UTC = 1 Des 03:00 WIB.
    chartPayment([400_000])->forceFill(['created_at' => '2026-11-30 20:00:00'])->save();

    $this->actingAs($this->finance)->get('/app/keuangan/pengajuan')->assertInertia(fn (Assert $page) => $page
        ->where('charts.monthly.4.unpaid', 0)
        ->where('charts.monthly.5.unpaid', 400000));
});

test('termin: umur jatuh tempo per kelompok dengan nilai filter', function () {
    $request = chartPayment([100_000, 200_000, 300_000, 400_000, 500_000, 600_000]);
    $dues = ['2026-11-01', '2026-12-10', '2026-12-20', '2027-01-05', '2027-03-01', null];
    foreach ($request->terms()->orderBy('sequence')->get() as $i => $term) {
        $term->update(['due_date' => $dues[$i]]);
    }

    $this->actingAs($this->finance)->get('/app/keuangan/termin')->assertInertia(fn (Assert $page) => $page
        ->has('charts.aging', 6)
        ->where('charts.aging.0.key', 'overdue_30')->where('charts.aging.0.amount', 100000)->where('charts.aging.0.filter', 'lewat')
        ->where('charts.aging.1.amount', 200000)->where('charts.aging.1.tone', 'critical')
        ->where('charts.aging.2.amount', 300000)->where('charts.aging.2.filter', '7hari')
        ->where('charts.aging.3.amount', 400000)->where('charts.aging.3.filter', null)
        ->where('charts.aging.4.amount', 500000)
        ->where('charts.aging.5', ['key' => 'none', 'label' => 'Tanpa jatuh tempo', 'tone' => 'muted', 'filter' => 'tanpa', 'count' => 1, 'amount' => 600000]));
});

test('termin: rincian per jenis mengikuti cakupan PIC', function () {
    $other = PaymentType::create(['name' => 'Komisi', 'code' => 'komisi', 'is_active' => true, 'required_document_categories' => []]);
    chartPayment([100_000]);
    chartPayment([800_000], type: $other);
    $elsewhere = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    chartPayment([5_000_000], collaboration: $elsewhere);

    $this->actingAs($this->finance)->get('/app/keuangan/termin')->assertInertia(fn (Assert $page) => $page
        ->where('charts.byType.0', ['id' => $this->type->id, 'label' => 'Fee KOL', 'count' => 2, 'amount' => 5100000])
        ->where('charts.byType.1.label', 'Komisi'));

    $this->actingAs($this->finance)->get("/app/keuangan/termin?pic={$this->collaboration->pic_user_id}")->assertInertia(fn (Assert $page) => $page
        ->has('charts.byType', 2)
        ->where('charts.byType.0.label', 'Komisi')
        ->where('charts.byType.1.amount', 100000));
});

test('jenis di luar lima terbesar digabung menjadi Lainnya', function () {
    foreach (range(1, 7) as $i) {
        $type = PaymentType::create(['name' => "Jenis {$i}", 'code' => "jenis-{$i}", 'is_active' => true, 'required_document_categories' => []]);
        chartPayment([$i * 100_000], type: $type);
    }

    $this->actingAs($this->finance)->get('/app/keuangan/termin')->assertInertia(fn (Assert $page) => $page
        ->has('charts.byType', PaymentCharts::TYPE_LIMIT + 1)
        ->where('charts.byType.0.label', 'Jenis 7')
        ->where('charts.byType.5', ['id' => null, 'label' => 'Lainnya (2 jenis)', 'count' => 2, 'amount' => 300000]));
});

test('riwayat: dibayar per bulan 12 bulan terakhir, atau sesuai periode', function () {
    $paid = chartPayment([250_000, 750_000], paid: 2);
    $paid->terms()->where('sequence', 1)->update(['paid_at' => '2026-08-15']);
    $paid->terms()->where('sequence', 2)->update(['paid_at' => '2026-12-02']);

    $this->actingAs($this->finance)->get('/app/keuangan/riwayat')->assertInertia(fn (Assert $page) => $page
        ->has('charts.months', 12)
        ->where('charts.truncated', false)
        ->where('charts.months.0.month', '2026-01')
        ->where('charts.months.7', ['month' => '2026-08', 'label' => 'Agt 2026', 'amount' => 250000, 'count' => 1])
        ->where('charts.months.11.amount', 750000)
        ->where('charts.byType.0.amount', 1000000));

    $this->actingAs($this->finance)->get('/app/keuangan/riwayat?dari=2026-08-01&sampai=2026-09-30')->assertInertia(fn (Assert $page) => $page
        ->has('charts.months', 2)
        ->where('charts.months.0.amount', 250000)
        ->where('charts.byType.0.amount', 250000));

    $this->actingAs($this->finance)->get('/app/keuangan/riwayat?dari=2020-01-01')->assertInertia(fn (Assert $page) => $page
        ->has('charts.months', PaymentCharts::MAX_MONTHS)
        ->where('charts.truncated', true)
        ->where('charts.months.23.month', '2026-12'));
});
