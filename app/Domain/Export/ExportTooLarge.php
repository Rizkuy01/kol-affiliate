<?php

namespace App\Domain\Export;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** Jumlah baris melebihi batas satu file (FR-DAT-05): pengguna diminta mempersempit filter. */
class ExportTooLarge extends RuntimeException
{
    public function __construct(public readonly int $rows, public readonly int $limit = Exporter::MAX_ROWS)
    {
        parent::__construct('Export melebihi batas baris.');
    }

    public function render(): RedirectResponse
    {
        return back()->with('error', sprintf(
            'Data yang cocok ada %s baris, melebihi batas %s baris per file. Persempit filter (mis. periode) lalu export lagi.',
            number_format($this->rows, 0, ',', '.'),
            number_format($this->limit, 0, ',', '.'),
        ));
    }
}
