<?php

namespace App\Domain\Payment\Support;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\Payment\Actions\SavePaymentRequest;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Models\User;

/**
 * Bentuk data pengajuan pembayaran untuk frontend. Rekening hanya ditampilkan penuh
 * untuk `payments.view_bank`; role lain melihat nomor tersamar (BRL-17).
 */
final class PaymentPresenter
{
    /**
     * @var list<string>
     */
    public const SUMMARY_RELATIONS = ['paymentType', 'terms', 'creator', 'collaboration.talent', 'collaboration.pic', 'collaboration.campaign'];

    /**
     * @return array<string, mixed>
     */
    public static function summary(PaymentRequest $request): array
    {
        $collaboration = $request->collaboration;
        $terms = $request->terms;
        $paid = $terms->filter(fn (PaymentTerm $t) => $t->status === PaymentTermStatus::Paid);
        $paidCents = $paid->sum(fn (PaymentTerm $t) => Money::toCents($t->amount));
        $totalCents = Money::toCents($request->total_amount);
        $cancelled = $request->status === PaymentRequestStatus::Cancelled;
        $nextTerm = $cancelled ? null : $terms->first(fn (PaymentTerm $t) => $t->status === PaymentTermStatus::Unpaid);

        return [
            'ulid' => $request->ulid,
            'reference_no' => $request->reference_no,
            'status' => self::status($request->status),
            'type' => $request->paymentType?->name,
            'reason' => $request->reason,
            'recipient_name' => $request->recipient_name,
            'total_amount' => $totalCents / 100,
            'paid_amount' => $paidCents / 100,
            'outstanding_amount' => $cancelled ? 0 : ($totalCents - $paidCents) / 100,
            'terms_paid' => $paid->count(),
            'terms_total' => $terms->count(),
            'next_term' => $nextTerm ? [
                'name' => $nextTerm->name,
                'amount' => Money::toCents($nextTerm->amount) / 100,
                'due_date' => $nextTerm->due_date?->toDateString(),
                'is_overdue' => $nextTerm->isOverdue(),
            ] : null,
            'is_editable' => $request->isEditable(),
            'created_by' => $request->creator?->name,
            'created_at' => $request->created_at?->toIso8601String(),
            'collaboration' => [
                'ulid' => $collaboration->ulid,
                'reference_no' => $collaboration->reference_no,
                'talent' => $collaboration->talent->name,
                'talent_ulid' => $collaboration->talent->ulid,
                'pic' => $collaboration->pic?->name,
                'campaign' => $collaboration->campaign?->name,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(PaymentRequest $request, User $user): array
    {
        $canViewBank = $user->can('viewBank', PaymentRequest::class);

        return [
            ...self::summary($request),
            'payment_type_id' => $request->payment_type_id,
            'bank' => self::bank($request, $canViewBank),
            'cancelled_reason' => $request->cancelled_reason,
            'cancelled_at' => $request->cancelled_at?->toIso8601String(),
            'cancelled_by' => $request->canceller?->name,
            'terms' => $request->terms->map(fn (PaymentTerm $term) => self::term($term, $request))->values()->all(),
            'documents' => $request->attachments->map(fn (Attachment $file) => self::file($file, route('internal.keuangan.pengajuan.dokumen.download', [$request, $file->ulid])))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function term(PaymentTerm $term, PaymentRequest $request): array
    {
        return [
            'ulid' => $term->ulid,
            'sequence' => $term->sequence,
            'name' => $term->name,
            'amount' => Money::toCents($term->amount) / 100,
            'due_date' => $term->due_date?->toDateString(),
            'status' => ['value' => $term->status->value, 'label' => $term->status->label(), 'badge' => $term->status->badge()],
            'is_overdue' => $request->status !== PaymentRequestStatus::Cancelled && $term->isOverdue(),
            'days_to_due' => $request->status === PaymentRequestStatus::Cancelled ? null : $term->daysToDue(),
            'paid_at' => $term->paid_at?->toDateString(),
            'payment_reference' => $term->payment_reference,
            'marked_paid_by' => $term->markedPaidBy?->name,
            'marked_paid_at' => $term->marked_paid_at?->toIso8601String(),
            'proofs' => $term->attachments->map(fn (Attachment $file) => self::file($file, route('internal.keuangan.termin.bukti.download', [$term->ulid, $file->ulid])))->values()->all(),
        ];
    }

    /**
     * @return array{name: string|null, account_number: string|null, account_holder: string|null, masked: bool}
     */
    public static function bank(PaymentRequest $request, bool $full): array
    {
        return $full
            ? ['name' => $request->bank_name, 'account_number' => $request->bank_account_number, 'account_holder' => $request->bank_account_holder, 'masked' => false]
            : ['name' => null, 'account_number' => $request->maskedAccountNumber(), 'account_holder' => null, 'masked' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public static function file(Attachment $file, string $url): array
    {
        return [
            'ulid' => $file->ulid,
            'category' => ['value' => $file->category->value, 'label' => $file->category->label()],
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size_bytes' => $file->size_bytes,
            'uploaded_by' => $file->uploader?->name,
            'created_at' => $file->created_at?->toIso8601String(),
            'url' => $url,
        ];
    }

    /**
     * @return array{value: string, label: string, badge: string}
     */
    public static function status(PaymentRequestStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'badge' => $status->badge()];
    }

    /**
     * Pilihan dan nilai awal dialog buat/ubah pengajuan.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(Collaboration $collaboration, User $user, ?PaymentRequest $request = null): array
    {
        $talent = $collaboration->talent;
        $talent->loadMissing('attachments');
        $canViewBank = $user->can('viewBank', PaymentRequest::class);

        $types = PaymentType::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($request, fn ($q) => $q->orWhere('id', $request->payment_type_id)))
            ->orderBy('name')
            ->get()
            ->map(fn (PaymentType $type) => [
                'value' => $type->id,
                'label' => $type->name,
                'required_documents' => array_map(fn (DocumentCategory $c) => [
                    'value' => $c->value,
                    'label' => $c->label(),
                    'from_talent' => $c->isSensitive(),
                    'available' => $c->isSensitive() && $talent->identityDocument($c) !== null,
                ], $type->requiredDocuments()),
            ])
            ->all();

        return [
            'paymentTypes' => $types,
            'documentCategories' => array_map(
                fn (DocumentCategory $c) => ['value' => $c->value, 'label' => $c->label()],
                [DocumentCategory::Invoice, DocumentCategory::Contract, DocumentCategory::ContentProof, DocumentCategory::Other],
            ),
            'maxTerms' => SavePaymentRequest::MAX_TERMS,
            'canEditBank' => $canViewBank,
            'talentHasBank' => filled($talent->bank_account_number) && filled($talent->bank_name),
            // Nilai awal pengajuan baru dari data talent; rekening penuh hanya untuk view_bank.
            'defaults' => [
                // Nama pemilik rekening termasuk data rekening: hanya dipakai bila boleh dilihat.
                'recipient_name' => ($canViewBank ? $talent->bank_account_holder : null) ?: $talent->name,
                'bank_name' => $canViewBank ? $talent->bank_name : null,
                'bank_account_number' => $canViewBank ? $talent->bank_account_number : null,
                'bank_account_holder' => $canViewBank ? $talent->bank_account_holder : null,
                'masked_account_number' => PaymentRequest::maskNumber($talent->bank_account_number),
            ],
        ];
    }

    /** Relasi yang dibutuhkan termRow(). */
    public const TERM_ROW_RELATIONS = ['paymentRequest.paymentType', 'paymentRequest.collaboration.talent', 'paymentRequest.collaboration.pic', 'paymentRequest.collaboration.campaign', 'markedPaidBy', 'attachments.uploader'];

    /**
     * Baris termin beserta ringkasan pengajuan & kerja samanya (daftar termin, riwayat, dashboard Finance).
     *
     * @return array<string, mixed>
     */
    public static function termRow(PaymentTerm $term): array
    {
        $paymentRequest = $term->paymentRequest;
        $collaboration = $paymentRequest->collaboration;

        return [
            ...self::term($term, $paymentRequest),
            'request' => [
                'ulid' => $paymentRequest->ulid,
                'reference_no' => $paymentRequest->reference_no,
                'type' => $paymentRequest->paymentType?->name,
                'recipient_name' => $paymentRequest->recipient_name,
                'status' => self::status($paymentRequest->status),
                'collaboration' => [
                    'ulid' => $collaboration->ulid,
                    'reference_no' => $collaboration->reference_no,
                    'talent' => $collaboration->talent->name,
                    'campaign' => $collaboration->campaign?->name,
                ],
            ],
        ];
    }
}
