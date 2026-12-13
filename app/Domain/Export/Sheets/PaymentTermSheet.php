<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kolom export termin: daftar termin belum dibayar dan riwayat pembayaran.
 * Rekening & NPWP hanya untuk pengguna dengan `payments.view_bank` (FR-DAT-04).
 */
final class PaymentTermSheet
{
    /**
     * @param  Builder<PaymentTerm>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(string $title, Builder $query, array $filters, User $user, bool $paid): ExportSheet
    {
        $sensitive = $user->can('payments.view_bank');
        $today = CarbonImmutable::parse(PaymentRequest::today()->toDateString());

        return new ExportSheet(
            $title,
            [
                ExportColumn::text('reference_no', 'No. pengajuan', 18),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('campaign', 'Campaign', 26),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('type', 'Jenis pembayaran', 18),
                ExportColumn::text('term', 'Termin', 16),
                ExportColumn::money('amount', 'Nominal'),
                ExportColumn::date('due_date', 'Jatuh tempo'),
                ...($paid ? [
                    ExportColumn::date('paid_at', 'Tanggal bayar'),
                    ExportColumn::text('payment_reference', 'Referensi pembayaran', 20),
                    ExportColumn::text('marked_by', 'Ditandai oleh', 20),
                ] : [
                    ExportColumn::number('days_overdue', 'Lewat (hari)', 12),
                ]),
                ExportColumn::text('recipient_name', 'Nama penerima', 24),
                ...($sensitive ? BankColumns::columns() : []),
            ],
            $query->with([
                'paymentRequest:id,reference_no,collaboration_id,payment_type_id,recipient_name,bank_name,bank_account_number,bank_account_holder',
                'paymentRequest.paymentType:id,name',
                'paymentRequest.collaboration:id,talent_id,campaign_id,pic_user_id',
                'paymentRequest.collaboration.talent' => fn ($q) => $q->withTrashed()->select($sensitive ? ['id', 'name', 'npwp'] : ['id', 'name']),
                'paymentRequest.collaboration.campaign:id,name',
                'paymentRequest.collaboration.pic:id,name',
                'markedPaidBy:id,name',
            ]),
            function (PaymentTerm $t) use ($sensitive, $today) {
                $request = $t->paymentRequest;
                $overdue = $t->due_date ? (int) CarbonImmutable::parse($t->due_date->toDateString())->diffInDays($today, false) : 0;

                return [
                    'reference_no' => $request?->reference_no,
                    'talent' => $request?->collaboration?->talent?->name,
                    'campaign' => $request?->collaboration?->campaign?->name,
                    'pic' => $request?->collaboration?->pic?->name,
                    'type' => $request?->paymentType?->name,
                    'term' => $t->name,
                    'amount' => (float) $t->amount,
                    'due_date' => $t->due_date,
                    'paid_at' => $t->paid_at,
                    'payment_reference' => $t->payment_reference,
                    'marked_by' => $t->markedPaidBy?->name,
                    'days_overdue' => $overdue > 0 ? $overdue : null,
                    'recipient_name' => $request?->recipient_name,
                    ...($sensitive ? BankColumns::values($request, $request?->collaboration?->talent?->npwp) : []),
                ];
            },
            $filters,
        );
    }
}
