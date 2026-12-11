<?php

namespace App\Domain\Export\Sheets;

use App\Domain\Export\ExportColumn;
use App\Domain\Payment\Models\PaymentRequest;

/** Kolom rekening & NPWP (FR-DAT-04): hanya disertakan untuk Admin dan Finance. */
final class BankColumns
{
    /**
     * @return list<ExportColumn>
     */
    public static function columns(): array
    {
        return [
            ExportColumn::text('bank_name', 'Bank', 14),
            ExportColumn::text('bank_account_number', 'No. rekening', 20),
            ExportColumn::text('bank_account_holder', 'Atas nama rekening', 24),
            ExportColumn::text('npwp', 'NPWP talent', 22),
        ];
    }

    /**
     * @return array{bank_name: ?string, bank_account_number: ?string, bank_account_holder: ?string, npwp: ?string}
     */
    public static function values(?PaymentRequest $request, ?string $npwp): array
    {
        return [
            'bank_name' => $request?->bank_name,
            'bank_account_number' => $request?->bank_account_number,
            'bank_account_holder' => $request?->bank_account_holder,
            'npwp' => $npwp,
        ];
    }
}
