<?php

namespace App\Domain\Notification\Notifications;

use App\Domain\Payment\Support\Money;

/**
 * Dasar ringkasan pengingat termin (N-18, N-19). Satu notifikasi merangkum semua termin
 * penerima dalam kondisi yang sama, sehingga lonceng tidak dibanjiri satu baris per termin.
 * Selama belum dibaca, notifikasi yang sama diperbarui, bukan ditambah (Notifier::sendDigest).
 *
 * @phpstan-type Summary array{count: int, amount: float, reference_no: string, term: string, due_date: string, days: int, finance: bool}
 */
abstract class PaymentTermsReminder extends AppNotification
{
    /**
     * @param  Summary  $summary  Ringkasan termin dalam cakupan penerima; termin pertama adalah yang paling mendesak.
     */
    public function __construct(public readonly array $summary) {}

    protected function totals(): string
    {
        return "{$this->summary['count']} termin, total ".Money::format($this->summary['amount']);
    }

    protected function first(): string
    {
        return "{$this->summary['reference_no']} · {$this->summary['term']}";
    }

    /** Cakupan penerima selain Finance: hanya pengajuan yang ia buat atau kerja sama yang ia pegang. */
    protected function scopeNote(): string
    {
        return $this->summary['finance'] ? '' : ' dari pengajuan Anda';
    }
}
