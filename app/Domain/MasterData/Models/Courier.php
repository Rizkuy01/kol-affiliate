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
     * Tautan pelacakan untuk nomor resi tertentu (FR-SHP-04), atau null jika template kosong.
     */
    public function trackingUrl(string $awb): ?string
    {
        if (! $this->tracking_url_template) {
            return null;
        }

        return str_replace(self::AWB_PLACEHOLDER, rawurlencode($awb), $this->tracking_url_template);
    }
}
