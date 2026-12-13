<?php

namespace App\Domain\Export;

/**
 * Satu kolom file export. Tipe menentukan format sel di XLSX
 * (angka tetap angka, tanggal tetap tanggal) agar bisa diolah di spreadsheet.
 */
final readonly class ExportColumn
{
    public const TEXT = 'text';

    public const NUMBER = 'number';

    public const MONEY = 'money';

    public const DATE = 'date';

    public const DATETIME = 'datetime';

    public const PERCENT = 'percent';

    private function __construct(
        public string $key,
        public string $label,
        public string $type,
        public float $width,
    ) {}

    public static function text(string $key, string $label, float $width = 20): self
    {
        return new self($key, $label, self::TEXT, $width);
    }

    public static function number(string $key, string $label, float $width = 12): self
    {
        return new self($key, $label, self::NUMBER, $width);
    }

    public static function money(string $key, string $label, float $width = 16): self
    {
        return new self($key, $label, self::MONEY, $width);
    }

    public static function date(string $key, string $label, float $width = 13): self
    {
        return new self($key, $label, self::DATE, $width);
    }

    public static function datetime(string $key, string $label, float $width = 18): self
    {
        return new self($key, $label, self::DATETIME, $width);
    }

    /** Nilai 0–1, tampil sebagai persen di XLSX. */
    public static function percent(string $key, string $label, float $width = 11): self
    {
        return new self($key, $label, self::PERCENT, $width);
    }
}
