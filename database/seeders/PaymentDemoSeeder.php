<?php

namespace Database\Seeders;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Actions\CancelPaymentRequest;
use App\Domain\Payment\Actions\MarkTermPaid;
use App\Domain\Payment\Actions\SavePaymentRequest;
use App\Domain\Payment\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Contoh pengajuan pembayaran: dibayar sebagian dengan termin lewat jatuh tempo,
 * belum dibayar, lunas, dan dibatalkan. Dibuat lewat action agar riwayat aktivitas terisi.
 */
class PaymentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (PaymentRequest::query()->exists()) {
            return;
        }

        $admin = User::query()->where('email', 'admin@kol.test')->first();
        $finance = User::query()->where('email', 'finance@kol.test')->first();
        if (! $admin || ! $finance) {
            return;
        }

        $save = app(SavePaymentRequest::class);
        $markPaid = app(MarkTermPaid::class);
        $cancel = app(CancelPaymentRequest::class);
        $type = fn (string $code) => (int) PaymentType::query()->where('code', $code)->value('id');
        $today = PaymentRequest::today();

        // [kerja sama, jenis, alasan, rekening, termin [nama, nominal, jatuh tempo (hari dari sekarang)], jumlah termin dibayar, dibatalkan]
        $plan = [
            ['COL-2026-00001', 'fee-kol', 'Fee 2 Reels Instagram dan 1 TikTok sesuai kesepakatan.', ['BCA', '8730125566', 'Nadia Kusuma'],
                [['DP', 1_500_000, -20], ['Pelunasan', 1_500_000, -3]], 1, false],
            ['COL-2026-00002', 'fee-kol', 'Fee 3 Instagram Story dengan swipe-up.', ['Mandiri', '1370019988776', 'Aulia Putri'],
                [['DP', 750_000, 4], ['Pelunasan', 1_250_000, 30]], 0, false],
            ['COL-2026-00003', 'penggantian-biaya', 'Penggantian ongkos studio untuk video review.', ['BNI', '0281734455', 'Dimas Pratama'],
                [['Pembayaran penuh', 350_000, 10]], 0, false],
            ['COL-2026-00005', 'fee-kol', 'Fee feed Instagram sunscreen.', ['BCA', '8730125566', 'Nadia Kusuma'],
                [['DP', 1_000_000, -45], ['Pelunasan', 1_000_000, -25]], 2, false],
            ['COL-2026-00003', 'fee-kol', 'Fee video YouTube (diganti pengajuan baru).', ['BNI', '0281734455', 'Dimas Pratama'],
                [['Pembayaran penuh', 2_500_000, 14]], 0, true],
        ];

        foreach ($plan as $i => [$reference, $typeCode, $reason, [$bank, $number, $holder], $terms, $paid, $cancelled]) {
            $collaboration = Collaboration::query()->where('reference_no', $reference)->first();
            if (! $collaboration) {
                continue;
            }

            // Pelaku di riwayat aktivitas: Admin membuat, Finance menandai dibayar.
            Auth::setUser($admin);
            $request = $save->create($collaboration, [
                'payment_type_id' => $type($typeCode),
                'reason' => $reason,
                'recipient_name' => $holder,
                'bank_name' => $bank,
                'bank_account_number' => $number,
                'bank_account_holder' => $holder,
                'terms' => array_map(fn (array $term) => [
                    'name' => $term[0],
                    'amount' => $term[1],
                    'due_date' => $today->addDays($term[2])->toDateString(),
                ], $terms),
            ], [], $admin);

            Auth::setUser($finance);
            foreach ($request->terms()->orderBy('sequence')->take($paid)->get() as $term) {
                $markPaid->handle($term, [
                    // Dibayar dua hari sebelum jatuh tempo, tidak melewati hari ini.
                    'paid_at' => min($term->due_date->subDays(2), $today)->toDateString(),
                    'payment_reference' => sprintf('TRF%s%03d', $today->format('ymd'), $i * 10 + $term->sequence),
                ], $finance);
            }

            if ($cancelled) {
                Auth::setUser($admin);
                $cancel->handle($request, 'Nominal berubah setelah negosiasi ulang; dibuat pengajuan baru.', $admin);
            }
        }

        PaymentRequest::query()->where('reference_no', 'PAY-'.$today->year.'-00001')->first()?->notes()->create([
            'author_id' => $finance->id,
            'body' => 'Pelunasan menunggu invoice final dari talent.',
        ]);

        Auth::forgetGuards();
    }
}
