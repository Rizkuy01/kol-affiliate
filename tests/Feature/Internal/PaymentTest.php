<?php

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\User\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->finance = userWithRole(Role::Finance);
    $this->type = PaymentType::create(['name' => 'Fee KOL', 'code' => 'fee-kol', 'is_active' => true, 'required_document_categories' => []]);
    $this->collaboration = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
    $this->collaboration->talent->forceFill([
        'bank_name' => 'BCA',
        'bank_account_number' => '8830123456',
        'bank_account_holder' => 'Nadia Kusuma',
    ])->save();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentPayload(array $overrides = []): array
{
    return array_merge([
        'payment_type_id' => test()->type->id,
        'reason' => 'Fee 2 Reels sesuai kesepakatan.',
        'recipient_name' => 'Nadia Kusuma',
        'bank_name' => 'BCA',
        'bank_account_number' => '8830123456',
        'bank_account_holder' => 'Nadia Kusuma',
        'terms' => [
            ['name' => 'DP', 'amount' => 1500000, 'due_date' => now()->addDays(3)->toDateString()],
            ['name' => 'Pelunasan', 'amount' => 1500000, 'due_date' => null],
        ],
    ], $overrides);
}

function paymentFor(Collaboration $collaboration, array $amounts = [1_000_000, 1_000_000], int $paid = 0): PaymentRequest
{
    return PaymentRequest::factory()->terms($amounts, $paid)->create(['collaboration_id' => $collaboration->id]);
}

describe('membuat pengajuan', function () {
    test('Admin membuat pengajuan: langsung belum dibayar, total dari termin, rekening terenkripsi', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $request = PaymentRequest::query()->with('terms')->sole();
        expect($request->status)->toBe(PaymentRequestStatus::Unpaid)
            ->and($request->reference_no)->toStartWith('PAY-'.now()->year.'-')
            ->and((float) $request->total_amount)->toBe(3000000.0)
            ->and($request->terms->pluck('name')->all())->toBe(['DP', 'Pelunasan'])
            ->and($request->terms->every(fn ($t) => $t->status === PaymentTermStatus::Unpaid))->toBeTrue()
            ->and($request->bank_account_number)->toBe('8830123456')
            ->and(DB::table('payment_requests')->value('bank_account_number'))->not->toContain('8830123456');
    });

    test('pengajuan hanya untuk kerja sama Disepakati atau Berjalan', function (CollaborationStatus $status, int $expected) {
        $collaboration = Collaboration::factory()->status($status)->create();

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$collaboration->ulid}/pembayaran", paymentPayload())
            ->assertStatus($expected);
    })->with([
        'Draft' => [CollaborationStatus::Draft, 403],
        'Ditunda' => [CollaborationStatus::OnHold, 403],
        'Selesai' => [CollaborationStatus::Completed, 403],
        'Dibatalkan' => [CollaborationStatus::Cancelled, 403],
        'Disepakati' => [CollaborationStatus::Agreed, 302],
    ]);

    test('Finance dan Management tidak dapat membuat pengajuan', function (Role $role) {
        $this->actingAs(userWithRole($role))
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload())
            ->assertForbidden();
    })->with([Role::Finance, Role::Management]);

    test('Superadmin membuat pengajuan dengan rekening talent dan tidak dapat mengisinya sendiri', function () {
        $superadmin = userWithRole(Role::Superadmin);

        $this->actingAs($superadmin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload())
            ->assertSessionHasErrors('bank_account_number');

        $this->actingAs($superadmin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload([
                'bank_name' => null, 'bank_account_number' => null, 'bank_account_holder' => null,
            ]))
            ->assertSessionHasNoErrors();

        $request = PaymentRequest::query()->sole();
        expect($request->bank_account_number)->toBe('8830123456')->and($request->bank_name)->toBe('BCA');

        $this->actingAs($superadmin)->get("/app/keuangan/pengajuan/{$request->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('paymentRequest.bank.masked', true)
            ->where('paymentRequest.bank.account_number', '•••• 3456')
            ->where('paymentRequest.bank.account_holder', null));
    });

    test('Superadmin ditolak bila talent belum punya rekening', function () {
        $this->collaboration->talent->forceFill(['bank_name' => null, 'bank_account_number' => null, 'bank_account_holder' => null])->save();

        $this->actingAs(userWithRole(Role::Superadmin))
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload([
                'bank_name' => null, 'bank_account_number' => null, 'bank_account_holder' => null,
            ]))
            ->assertSessionHasErrors('bank_account_number');
    });

    test('validasi termin dan dokumen wajib per jenis pembayaran', function () {
        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload(['terms' => []]))
            ->assertSessionHasErrors('terms');

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload(['terms' => [['name' => 'DP', 'amount' => 0]]]))
            ->assertSessionHasErrors('terms.0.amount');

        $this->type->update(['required_document_categories' => ['invoice', 'npwp']]);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload())
            ->assertSessionHasErrors(['documents' => 'Dokumen wajib untuk Fee KOL belum lengkap: Invoice, NPWP (lengkapi di Data Sensitif talent).']);

        expect(PaymentRequest::query()->count())->toBe(0);
    });

    test('dokumen pendukung diunggah bersama pengajuan', function () {
        Storage::fake('local');
        $this->type->update(['required_document_categories' => ['invoice']]);

        $this->actingAs($this->admin)
            ->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload([
                'documents' => [['category' => 'invoice', 'file' => UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf')]],
            ]))
            ->assertSessionHasNoErrors();

        $request = PaymentRequest::query()->sole();
        expect($request->attachments()->sole()->category)->toBe(DocumentCategory::Invoice);
    });
});

describe('mengubah dan membatalkan', function () {
    test('Admin mengubah termin selama belum ada yang dibayar', function () {
        $request = paymentFor($this->collaboration);
        $first = $request->terms()->first();

        $this->actingAs($this->admin)
            ->put("/app/keuangan/pengajuan/{$request->ulid}", paymentPayload([
                'terms' => [
                    ['ulid' => $first->ulid, 'name' => 'DP 30%', 'amount' => 900000],
                    ['name' => 'Pelunasan', 'amount' => 2100000],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $request->refresh()->load('terms');
        expect((float) $request->total_amount)->toBe(3000000.0)
            ->and($request->terms->pluck('name')->all())->toBe(['DP 30%', 'Pelunasan'])
            ->and($request->terms->first()->ulid)->toBe($first->ulid)
            ->and(Activity::query()->where('description', 'Termin diubah')->exists())->toBeTrue();
    });

    test('pengajuan terkunci setelah ada termin dibayar', function () {
        $request = paymentFor($this->collaboration, paid: 1);

        $this->actingAs($this->admin)->put("/app/keuangan/pengajuan/{$request->ulid}", paymentPayload())->assertForbidden();
        $this->actingAs($this->admin)->post("/app/keuangan/pengajuan/{$request->ulid}/batal", ['reason' => 'Batal'])->assertForbidden();
    });

    test('pembatalan wajib alasan', function () {
        $request = paymentFor($this->collaboration);

        $this->actingAs($this->admin)->post("/app/keuangan/pengajuan/{$request->ulid}/batal", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post("/app/keuangan/pengajuan/{$request->ulid}/batal", ['reason' => 'Talent membatalkan kerja sama.'])->assertSessionHasNoErrors();

        expect($request->refresh()->status)->toBe(PaymentRequestStatus::Cancelled)
            ->and($request->cancelled_reason)->toBe('Talent membatalkan kerja sama.')
            ->and($request->cancelled_by)->toBe($this->admin->id);
    });
});

describe('termin oleh Finance', function () {
    test('Finance menandai termin dibayar: sebagian lalu lunas', function () {
        Storage::fake('local');
        $request = paymentFor($this->collaboration);
        [$first, $second] = $request->terms()->get()->all();

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$first->ulid}/bayar", [
            'paid_at' => now()->toDateString(),
            'payment_reference' => 'TRF-001',
            'proof' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        expect($request->refresh()->status)->toBe(PaymentRequestStatus::PartiallyPaid)
            ->and($first->refresh()->payment_reference)->toBe('TRF-001')
            ->and($first->marked_paid_by)->toBe($this->finance->id)
            ->and($first->attachments()->sole()->category)->toBe(DocumentCategory::TransferProof);

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$second->ulid}/bayar", [
            'paid_at' => now()->toDateString(),
            'payment_reference' => 'TRF-002',
        ])->assertSessionHasNoErrors();

        expect($request->refresh()->status)->toBe(PaymentRequestStatus::Paid);
    });

    test('tanda dibayar wajib tanggal dan referensi, tidak boleh tanggal mendatang', function () {
        $term = paymentFor($this->collaboration)->terms()->first();

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/bayar", [
            'paid_at' => now()->addDay()->toDateString(),
            'payment_reference' => '',
        ])->assertSessionHasErrors(['paid_at', 'payment_reference']);
    });

    test('hanya Finance yang menandai dibayar', function (Role $role) {
        $term = paymentFor($this->collaboration)->terms()->first();

        $this->actingAs(userWithRole($role))->post("/app/keuangan/termin/{$term->ulid}/bayar", [
            'paid_at' => now()->toDateString(),
            'payment_reference' => 'TRF-001',
        ])->assertForbidden();
    })->with([Role::Admin, Role::Superadmin, Role::Management]);

    test('termin pengajuan yang dibatalkan tidak dapat ditandai dibayar', function () {
        $request = PaymentRequest::factory()->terms([500000])->cancelled()->create(['collaboration_id' => $this->collaboration->id]);

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$request->terms()->first()->ulid}/bayar", [
            'paid_at' => now()->toDateString(),
            'payment_reference' => 'TRF-001',
        ])->assertForbidden();
    });

    test('koreksi tanda dibayar wajib alasan dan mengembalikan status', function () {
        $request = paymentFor($this->collaboration, paid: 2);
        $term = $request->terms()->first();

        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/koreksi", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->finance)->post("/app/keuangan/termin/{$term->ulid}/koreksi", ['reason' => 'Salah pilih termin.'])->assertSessionHasNoErrors();

        expect($term->refresh()->status)->toBe(PaymentTermStatus::Unpaid)
            ->and($term->paid_at)->toBeNull()
            ->and($request->refresh()->status)->toBe(PaymentRequestStatus::PartiallyPaid)
            ->and(Activity::query()->where('event', 'term_paid_reverted')->value('description'))->toContain('Alasan: Salah pilih termin.');
    });

    test('hanya Finance yang menambah catatan', function () {
        $request = paymentFor($this->collaboration);

        $this->actingAs($this->admin)->post("/app/keuangan/pengajuan/{$request->ulid}/catatan", ['body' => 'Cek'])->assertForbidden();
        $this->actingAs($this->finance)->post("/app/keuangan/pengajuan/{$request->ulid}/catatan", ['body' => 'Invoice belum ada.'])->assertSessionHasNoErrors();

        expect($request->notes()->sole()->body)->toBe('Invoice belum ada.');
    });
});

describe('visibilitas dan privasi', function () {
    test('rekening penuh hanya untuk Admin dan Finance', function (Role $role, bool $full) {
        $request = paymentFor($this->collaboration);

        $this->actingAs(userWithRole($role))->get("/app/keuangan/pengajuan/{$request->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('paymentRequest.bank.masked', ! $full)
            ->where('paymentRequest.bank.account_number', $full ? '1234567890' : '•••• 7890'));
    })->with([
        'Admin' => [Role::Admin, true],
        'Finance' => [Role::Finance, true],
        'Management' => [Role::Management, false],
        'Superadmin' => [Role::Superadmin, false],
    ]);

    test('riwayat tidak memuat nomor rekening', function () {
        $this->actingAs($this->admin)->post("/app/collaboration/{$this->collaboration->ulid}/pembayaran", paymentPayload());

        $log = Activity::query()->where('subject_type', (new PaymentRequest)->getMorphClass())->where('event', 'created')->sole();
        expect(json_encode($log->properties))->not->toContain('8830123456')
            ->and($log->properties['sensitive'])->toBe(['Data rekening']);
    });

    test('Finance hanya melihat kerja sama yang memiliki pengajuan', function () {
        $other = Collaboration::factory()->status(CollaborationStatus::InProgress)->create();
        paymentFor($this->collaboration);

        $this->actingAs($this->finance)->get("/app/collaboration/{$this->collaboration->ulid}")->assertOk();
        $this->actingAs($this->finance)->get("/app/collaboration/{$other->ulid}")->assertForbidden();
        $this->actingAs($this->finance)->get('/app/collaboration')->assertInertia(fn (Assert $page) => $page
            ->has('collaborations.data', 1)
            ->where('collaborations.data.0.ulid', $this->collaboration->ulid));
    });
});

describe('integrasi', function () {
    test('pengajuan belum lunas menahan penutupan kerja sama', function () {
        $request = paymentFor($this->collaboration, paid: 1);

        $this->actingAs($this->admin)->get("/app/collaboration/{$this->collaboration->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('completionBlockers', ["Pengajuan {$request->reference_no} masih Dibayar sebagian"])
            ->has('paymentRequests', 1)
            ->where('can.createPayment', true));
    });

    test('ringkasan campaign menghitung pembayaran diajukan dan dibayar', function () {
        $this->collaboration->forceFill(['campaign_id' => Campaign::factory()->create()->id])->save();
        paymentFor($this->collaboration, [1_000_000, 2_000_000], paid: 1);
        PaymentRequest::factory()->terms([500000])->cancelled()->create(['collaboration_id' => $this->collaboration->id]);

        $this->actingAs($this->admin)->get("/app/campaign/{$this->collaboration->campaign->ulid}")->assertInertia(fn (Assert $page) => $page
            ->where('summary.payment_submitted', 3000000)
            ->where('summary.payment_paid', 1000000));
    });

    test('daftar termin belum dibayar diurutkan dari jatuh tempo terdekat', function () {
        $request = paymentFor($this->collaboration, [100000, 200000]);
        $request->terms()->orderBy('sequence')->first()->update(['due_date' => now()->subDays(2)->toDateString()]);
        $request->terms()->orderByDesc('sequence')->first()->update(['due_date' => null]);
        $soon = paymentFor($this->collaboration, [300000]);

        $this->actingAs($this->finance)->get('/app/keuangan/termin')->assertInertia(fn (Assert $page) => $page
            ->component('internal/keuangan/termin')
            ->has('terms.data', 3)
            ->where('terms.data.0.is_overdue', true)
            ->where('terms.data.1.request.reference_no', $soon->reference_no)
            ->where('terms.data.2.due_date', null)
            ->where('summary.overdue_count', 1)
            ->where('canMarkPaid', true));

        $this->actingAs($this->finance)->get('/app/keuangan/termin?jatuh_tempo=lewat')->assertInertia(fn (Assert $page) => $page->has('terms.data', 1));
    });

    test('daftar pengajuan dan riwayat pembayaran dengan filter', function () {
        $open = paymentFor($this->collaboration);
        $paid = paymentFor($this->collaboration, [500000], paid: 1);

        $this->actingAs($this->finance)->get('/app/keuangan/pengajuan')->assertInertia(fn (Assert $page) => $page
            ->component('internal/keuangan/pengajuan/index')
            ->has('requests.data', 2)
            ->where('requests.data.0.reference_no', $open->reference_no)
            ->where('summary.unpaid', 1)
            ->where('summary.outstanding', 2000000));

        $this->actingAs($this->finance)->get('/app/keuangan/pengajuan?status=paid')->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.reference_no', $paid->reference_no));

        $this->actingAs($this->finance)->get('/app/keuangan/riwayat')->assertInertia(fn (Assert $page) => $page
            ->component('internal/keuangan/riwayat')
            ->has('terms.data', 1)
            ->where('summary.amount', 500000));
    });
});
