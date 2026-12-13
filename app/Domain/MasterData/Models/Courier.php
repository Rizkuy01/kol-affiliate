<?php

namespace App\Domain\MasterData\Models;

/**
 * Ekspedisi pengiriman (SRS §4.7 `couriers`).
 *
 * @property string|null $tracking_url_template
 */
class Courier extends MasterDataModel
{
    public const AWB_PLACEHOLDER = '{awb}';

    protected $table = 'couriers';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'tracking_url_template', 'is_active'];

    /**
     * Tautan ke halaman lacak resmi ekspedisi (FR-SHP-04), atau null jika template kosong.
     * Bila template tidak memuat {awb}, tautannya adalah halaman lacak umum: resi
     * perlu ditempel sendiri (frontend menyalinnya ke clipboard saat tautan diklik).
     */
    public function trackingUrl(string $awb): ?string
    {
        if (! $this->tracking_url_template) {
            return null;
        }

        return str_replace(self::AWB_PLACEHOLDER, rawurlencode($awb), $this->tracking_url_template);
    }

    /** True bila tautan pelacakan langsung menampilkan hasil untuk resi tersebut. */
    public function trackingLinksDirectly(): bool
    {
        return $this->tracking_url_template !== null && str_contains($this->tracking_url_template, self::AWB_PLACEHOLDER);
    }
}
