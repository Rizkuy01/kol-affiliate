<?php

namespace Database\Factories;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Shared\Support\ReferenceNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pengajuan dengan satu termin senilai total. Pakai terms() untuk beberapa termin,
 * dan paidTerms() untuk menandai termin pertama sebagai dibayar.
 *
 * @extends Factory<PaymentRequest>
 */
class PaymentRequestFactory extends Factory
{
    protected $model = PaymentRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_no' => fn () => ReferenceNumber::next('PAY', 5),
            'collaboration_id' => fn () => Collaboration::factory()->status(CollaborationStatus::InProgress)->create()->id,
            'payment_type_id' => fn () => PaymentType::query()->firstOrCreate(['code' => 'fee-kol'], ['name' => 'Fee KOL', 'is_active' => true])->id,
            'total_amount' => 1_000_000,
            'reason' => 'Fee konten sesuai kesepakatan.',
            'recipient_name' => fake()->name(),
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => fake()->name(),
            'status' => PaymentRequestStatus::Unpaid,
        ];
    }

    /**
     * @param  list<int>  $amounts  Nominal tiap termin; total pengajuan menyesuaikan.
     * @param  int  $paid  Jumlah termin pertama yang sudah dibayar.
     */
    public function terms(array $amounts = [1_000_000], int $paid = 0): static
    {
        return $this
            ->state(fn () => [
                'total_amount' => array_sum($amounts),
                'status' => match (true) {
                    $paid === 0 => PaymentRequestStatus::Unpaid,
                    $paid >= count($amounts) => PaymentRequestStatus::Paid,
                    default => PaymentRequestStatus::PartiallyPaid,
                },
            ])
            ->afterCreating(function (PaymentRequest $request) use ($amounts, $paid) {
                foreach (array_values($amounts) as $index => $amount) {
                    $term = $request->terms()->make([
                        'sequence' => $index + 1,
                        'name' => count($amounts) === 1 ? 'Pembayaran penuh' : 'Termin '.($index + 1),
                        'amount' => $amount,
                        'due_date' => now()->addDays(7 * ($index + 1))->toDateString(),
                    ]);
                    $term->status = $index < $paid ? PaymentTermStatus::Paid : PaymentTermStatus::Unpaid;
                    if ($index < $paid) {
                        $term->paid_at = now()->subDay()->toDateString();
                        $term->payment_reference = 'TRF'.fake()->numerify('########');
                        $term->marked_paid_at = now();
                    }
                    $term->save();
                }
            });
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => PaymentRequestStatus::Cancelled,
            'cancelled_reason' => 'Kerja sama batal.',
            'cancelled_at' => now(),
        ]);
    }
}
