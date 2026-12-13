<?php

namespace App\Domain\Payment\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Notification\Notifications\PaymentTermStatusChanged;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Payment\Support\Money;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finance menandai termin sebagai dibayar penuh (FR-PAY-07): tanggal bayar dan
 * referensi transfer wajib, bukti transfer opsional. Status pengajuan dihitung ulang.
 */
class MarkTermPaid
{
    public const FOLDER = 'payment-term';

    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly StoreAttachment $attachments,
        private readonly RecalculatePaymentRequestStatus $recalculate,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{paid_at: string, payment_reference: string, proof?: UploadedFile|null}  $data
     */
    public function handle(PaymentTerm $term, array $data, User $user): PaymentTerm
    {
        return DB::transaction(function () use ($term, $data, $user) {
            // Kunci pengajuan agar dua Finance tidak menandai termin bersamaan.
            $request = PaymentRequest::query()->whereKey($term->payment_request_id)->lockForUpdate()->firstOrFail();
            $term = PaymentTerm::query()->whereKey($term->id)->firstOrFail();

            if ($request->status === PaymentRequestStatus::Cancelled) {
                throw ValidationException::withMessages(['paid_at' => 'Pengajuan sudah dibatalkan.']);
            }
            if ($term->status === PaymentTermStatus::Paid) {
                throw ValidationException::withMessages(['paid_at' => "Termin {$term->name} sudah ditandai dibayar."]);
            }

            $reference = trim($data['payment_reference']);
            $term->status = PaymentTermStatus::Paid;
            $term->paid_at = CarbonImmutable::parse($data['paid_at'])->startOfDay();
            $term->payment_reference = $reference;
            $term->marked_paid_by = $user->id;
            $term->marked_paid_at = CarbonImmutable::now();
            $term->save();

            if (($data['proof'] ?? null) instanceof UploadedFile) {
                $this->attachments->handle($term, self::FOLDER, $data['proof'], DocumentCategory::TransferProof, $user);
            }

            $this->recorder->action($request, 'term_paid', sprintf(
                'Termin %s ditandai dibayar: %s, tanggal %s, referensi %s',
                $term->name,
                Money::format($term->amount),
                $term->paid_at->translatedFormat('d M Y'),
                $reference,
            ));
            $this->recalculate->handle($request);
            $this->notifyTermChange($request, $term, false, $user);

            return $term;
        });
    }

    private function notifyTermChange(PaymentRequest $request, PaymentTerm $term, bool $reverted, User $user): void
    {
        $collaboration = $request->collaboration;
        $term->setRelation('paymentRequest', $request);
        $this->notifier->send(
            [$request->creator, ...Notifier::picOrAdmins($collaboration), Notifier::talentOf($collaboration)],
            new PaymentTermStatusChanged($term, $reverted),
            $user,
        );
    }
}
