<?php

namespace App\Domain\MasterData\Enums;

use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\MasterDataModel;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Shared\Enums\DocumentCategory;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Jenis master data yang dikelola di `/app/pengaturan/master/{jenis}` (FR-SET-02).
 * Nilai enum adalah slug URL.
 */
enum MasterDataType: string
{
    case Courier = 'ekspedisi';
    case Platform = 'platform';
    case ContentFormat = 'format-konten';
    case Niche = 'niche';
    case PaymentType = 'jenis-pembayaran';

    public function label(): string
    {
        return match ($this) {
            self::Courier => 'Ekspedisi',
            self::Platform => 'Platform',
            self::ContentFormat => 'Format konten',
            self::Niche => 'Niche',
            self::PaymentType => 'Jenis pembayaran',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Courier => 'Daftar ekspedisi untuk pencatatan pengiriman. Template URL pelacakan membuat nomor resi dapat diklik.',
            self::Platform => 'Platform media sosial dan marketplace untuk akun talent dan deliverables.',
            self::ContentFormat => 'Format konten yang dapat dipilih saat membuat deliverable.',
            self::Niche => 'Kategori atau niche talent.',
            self::PaymentType => 'Jenis pengajuan pembayaran beserta dokumen pendukung yang wajib dilampirkan.',
        };
    }

    /**
     * @return class-string<MasterDataModel>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Courier => Courier::class,
            self::Platform => Platform::class,
            self::ContentFormat => ContentFormat::class,
            self::Niche => Niche::class,
            self::PaymentType => PaymentType::class,
        };
    }

    /**
     * @param  class-string<MasterDataModel>  $class
     */
    public static function fromModel(string $class): self
    {
        foreach (self::cases() as $case) {
            if ($case->modelClass() === $class) {
                return $case;
            }
        }

        throw new \InvalidArgumentException("{$class} bukan model master data.");
    }

    /**
     * @return Builder<MasterDataModel>
     */
    public function query()
    {
        return $this->modelClass()::query();
    }

    /**
     * Aturan validasi form. `$ignoreId` dipakai saat mengubah data.
     *
     * @return array<string, mixed>
     */
    public function rules(?int $ignoreId = null): array
    {
        $table = (new ($this->modelClass()))->getTable();

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique($table, 'code')->ignore($ignoreId)],
            'is_active' => ['boolean'],
        ];

        return match ($this) {
            self::Courier => [
                ...$rules,
                'tracking_url_template' => ['nullable', 'string', 'max:255', self::trackingTemplateRule()],
            ],
            self::PaymentType => [
                ...$rules,
                'required_document_categories' => ['array'],
                'required_document_categories.*' => ['distinct', Rule::in(array_map(fn (DocumentCategory $c) => $c->value, DocumentCategory::forPaymentRequest()))],
            ],
            default => $rules,
        };
    }

    /**
     * Template harus berisi {awb} dan menjadi URL http(s) yang valid setelah {awb} diganti.
     */
    private static function trackingTemplateRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            // {awb} opsional: tanpa {awb}, tautan membuka halaman lacak resmi dan resi disalin ke clipboard.
            if (! is_string($value)) {
                $fail('Template URL pelacakan harus berupa URL http/https yang valid.');

                return;
            }

            $sample = str_replace(Courier::AWB_PLACEHOLDER, 'JP1234567890', $value);
            $scheme = parse_url($sample, PHP_URL_SCHEME);

            if (! in_array($scheme, ['http', 'https'], true) || filter_var($sample, FILTER_VALIDATE_URL) === false) {
                $fail('Template URL pelacakan harus berupa URL http/https yang valid.');
            }
        };
    }

    /**
     * Field tambahan selain name/code/is_active.
     *
     * @return list<string>
     */
    public function extraFields(): array
    {
        return match ($this) {
            self::Courier => ['tracking_url_template'],
            self::PaymentType => ['required_document_categories'],
            default => [],
        };
    }

    /**
     * Data satu baris untuk frontend (dipilih eksplisit, SRS §3.4).
     *
     * @return array<string, mixed>
     */
    public function toRow(MasterDataModel $model): array
    {
        $row = [
            'id' => $model->id,
            'name' => $model->name,
            'code' => $model->code,
            'is_active' => $model->is_active,
        ];

        return match ($this) {
            self::Courier => [...$row, 'tracking_url_template' => $model->tracking_url_template],
            self::PaymentType => [...$row, 'required_document_categories' => $model->required_document_categories ?? []],
            default => $row,
        };
    }
}
