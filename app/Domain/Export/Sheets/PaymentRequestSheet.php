<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Export\ExportColumn;
use App\Domain\Export\ExportSheet;
use App\Domain\Payment\Enums\PaymentRequestStatus;
use App\Domain\Payment\Enums\PaymentTermStatus;
use App\Domain\Payment\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kolom export pengajuan pembayaran, dipakai daftar pengajuan dan laporan pembayaran (RPT-05).
 * Rekening & NPWP hanya untuk pengguna dengan `payments.view_bank` (FR-DAT-04).
 */
final class PaymentRequestSheet
{
    /**
     * @param  Builder<PaymentRequest>  $query  Sudah terfilter dan terurut.
     * @param  array<string, string>  $filters
     */
    public static function make(string $title, Builder $query, array $filters, User $user): ExportSheet
    {
        $sensitive = $user->can('payments.view_bank');
        $today = PaymentRequest::today()->toDateString();

        return new ExportSheet(
            $title,
            [
                ExportColumn::text('reference_no', 'No. pengajuan', 18),
                ExportColumn::date('created_at', 'Tanggal pengajuan', 14),
                ExportColumn::text('collaboration', 'No. kerja sama', 16),
                ExportColumn::text('talent', 'Talent', 26),
                ExportColumn::text('campaign', 'Campaign', 26),
                ExportColumn::text('pic', 'PIC', 20),
                ExportColumn::text('type', 'Jenis pembayaran', 18),
                ExportColumn::text('status', 'Status', 14),
                ExportColumn::money('total_amount', 'Total diajukan'),
                ExportColumn::money('paid_amount', 'Sudah dibayar'),
                ExportColumn::money('outstanding_amount', 'Sisa'),
                ExportColumn::number('terms', 'Jumlah termin', 12),
                ExportColumn::date('next_due', 'Jatuh tempo berikutnya', 16),
                ExportColumn::text('overdue', 'Lewat jatuh tempo', 14),
                ExportColumn::date('last_paid_at', 'Terakhir dibayar', 14),
                ExportColumn::text('recipient_name', 'Nama penerima', 24),
                ...($sensitive ? BankColumns::columns() : []),
                ExportColumn::text('reason', 'Alasan pengajuan', 40),
            ],
            $query->with([
                'terms', 'paymentType:id,name',
                'collaboration:id,reference_no,talent_id,campaign_id,pic_user_id',
                'collaboration.talent' => fn ($q) => $q->withTrashed()->select($sensitive ? ['id', 'name', 'npwp'] : ['id', 'name']),
                'collaboration.campaign:id,name', 'collaboration.pic:id,name',
            ]),
            function (PaymentRequest $r) use ($sensitive, $today) {
                $paid = $r->terms->where('status', PaymentTermStatus::Paid);
                $unpaid = $r->terms->where('status', PaymentTermStatus::Unpaid);
                $open = in_array($r->status->value, PaymentRequestStatus::openValues(), true);
                $next = $unpaid->whereNotNull('due_date')->sortBy('due_date')->first();

                return [
                    'reference_no' => $r->reference_no,
                    'created_at' => $r->created_at?->setTimezone(PaymentRequest::TIMEZONE)->toDateString(),
                    'collaboration' => $r->collaboration?->reference_no,
                    'talent' => $r->collaboration?->talent?->name,
                    'campaign' => $r->collaboration?->campaign?->name,
                    'pic' => $r->collaboration?->pic?->name,
                    'type' => $r->paymentType?->name,
                    'status' => $r->status->label(),
                    'total_amount' => (float) $r->total_amount,
                    'paid_amount' => (float) $paid->sum('amount'),
                    'outstanding_amount' => $open ? (float) $unpaid->sum('amount') : 0,
                    'terms' => $r->terms->count(),
                    'next_due' => $open ? $next?->due_date : null,
                    'overdue' => $open && $next?->due_date && $next->due_date->toDateString() < $today ? 'Ya' : '',
                    'last_paid_at' => $paid->max('paid_at'),
                    'recipient_name' => $r->recipient_name,
                    ...($sensitive ? BankColumns::values($r, $r->collaboration?->talent?->npwp) : []),
                    'reason' => $r->reason,
                ];
            },
            $filters,
        );
    }
}
