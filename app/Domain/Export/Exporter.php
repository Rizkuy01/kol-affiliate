<?php

namespace App\Domain\Export;

use App\Domain\ActivityLog\ActivityRecorder;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\WriterInterface;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export XLSX/CSV (FR-DAT-03..06): maksimal 10.000 baris per file, ditulis bertahap
 * agar hemat memori, dan setiap export dicatat di log aktivitas.
 */
class Exporter
{
    public const MAX_ROWS = 10000;

    public const FORMATS = ['xlsx', 'csv'];

    public const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly ActivityRecorder $recorder,
        private readonly int $maxRows = self::MAX_ROWS,
    ) {}

    /**
     * @throws ExportTooLarge
     */
    public function download(ExportSheet $sheet, string $format): StreamedResponse
    {
        $format = in_array($format, self::FORMATS, true) ? $format : 'xlsx';
        $rows = $sheet->count();

        if ($rows > $this->maxRows) {
            throw new ExportTooLarge($rows, $this->maxRows);
        }

        $this->recorder->export($sheet->title, $format, $sheet->filters, $rows);

        $filename = Str::slug($sheet->title).'-'.CarbonImmutable::now()->format('Ymd-His').'.'.$format;

        return response()->streamDownload(
            fn () => $this->write($sheet, $format),
            $filename,
            ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function write(ExportSheet $sheet, string $format): void
    {
        $writer = $format === 'csv' ? new CsvWriter : $this->xlsxWriter($sheet);
        $writer->openToFile('php://output');

        if ($writer instanceof XlsxWriter) {
            $writer->getCurrentSheet()->setName(Str::limit($sheet->title, 31, ''));
            $writer->getCurrentSheet()->setSheetView((new SheetView)->setFreezeRow(2));
        }

        $writer->addRow(Row::fromValues(
            array_map(fn (ExportColumn $c) => $c->label, $sheet->columns),
            $format === 'csv' ? null : (new Style)->setFontBold(),
        ));

        $styles = $format === 'csv' ? [] : $this->columnStyles($sheet->columns);

        foreach ($sheet->rows() as $values) {
            $writer->addRow($this->row($sheet->columns, $values, $format, $styles));
        }

        $writer->close();
    }

    private function xlsxWriter(ExportSheet $sheet): WriterInterface
    {
        $options = new XlsxOptions;
        foreach ($sheet->columns as $index => $column) {
            $options->setColumnWidth($column->width, $index + 1);
        }

        return new XlsxWriter($options);
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @return array<int, Style>
     */
    private function columnStyles(array $columns): array
    {
        $formats = [
            ExportColumn::NUMBER => '#,##0',
            ExportColumn::MONEY => '#,##0',
            ExportColumn::DATE => 'dd/mm/yyyy',
            ExportColumn::DATETIME => 'dd/mm/yyyy hh:mm',
            ExportColumn::PERCENT => '0.0%',
        ];

        $styles = [];
        foreach ($columns as $index => $column) {
            if (isset($formats[$column->type])) {
                $styles[$index] = (new Style)->setFormat($formats[$column->type]);
            }
        }

        return $styles;
    }

    /**
     * @param  list<ExportColumn>  $columns
     * @param  array<string, mixed>  $values
     * @param  array<int, Style>  $styles
     */
    private function row(array $columns, array $values, string $format, array $styles): Row
    {
        $cells = [];
        foreach ($columns as $index => $column) {
            $cells[] = Cell::fromValue($this->value($column, $values[$column->key] ?? null, $format), $styles[$index] ?? null);
        }

        return new Row($cells);
    }

    private function value(ExportColumn $column, mixed $value, string $format): bool|DateTimeInterface|float|int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($column->type) {
            ExportColumn::NUMBER, ExportColumn::MONEY, ExportColumn::PERCENT => is_numeric($value) ? $value + 0 : (string) $value,
            ExportColumn::DATE, ExportColumn::DATETIME => $this->date($column, $value, $format),
            default => $this->text($value),
        };
    }

    /** Tanggal apa adanya; tanggal-waktu ditampilkan dalam WIB. */
    private function date(ExportColumn $column, mixed $value, string $format): DateTimeInterface|string
    {
        $date = $column->type === ExportColumn::DATETIME
            ? CarbonImmutable::parse($value)->setTimezone(self::TIMEZONE)
            : CarbonImmutable::parse($value instanceof DateTimeInterface ? $value->format('Y-m-d') : (string) $value)->startOfDay();

        if ($format === 'csv') {
            return $column->type === ExportColumn::DATE ? $date->toDateString() : $date->format('Y-m-d H:i');
        }

        // XLSX menyimpan tanggal tanpa zona waktu: pakai jam dinding WIB.
        return new DateTimeImmutable($date->format('Y-m-d H:i:s'));
    }

    /** Teks yang diawali = + - @ diberi petik agar tidak dieksekusi sebagai rumus spreadsheet. */
    private function text(mixed $value): string
    {
        $text = is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
