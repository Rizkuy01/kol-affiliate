<?php

namespace Database\Seeders;

use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\MasterDataModel;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\MasterData\Models\Platform;
use Illuminate\Database\Seeder;

/**
 * Master data awal (NFR-MNT-03). Nilai umum yang dapat diubah Superadmin.
 * Idempoten: data dicocokkan berdasarkan `code`, dan data yang sudah ada
 * tidak ditimpa agar perubahan Superadmin tetap terjaga.
 */
class MasterDataSeeder extends Seeder
{
    /**
     * Template URL pelacakan sengaja dikosongkan: format URL resmi tiap ekspedisi
     * perlu diverifikasi dulu, lalu diisi Superadmin dari menu Master data.
     *
     * @var list<array{0: string, 1: string}>
     */
    public const COURIERS = [
        ['jne', 'JNE'],
        ['jnt', 'J&T Express'],
        ['sicepat', 'SiCepat'],
        ['anteraja', 'AnterAja'],
        ['ninja', 'Ninja Xpress'],
        ['pos', 'Pos Indonesia'],
        ['tiki', 'TIKI'],
        ['lion', 'Lion Parcel'],
        ['idexpress', 'ID Express'],
        ['sap', 'SAP Express'],
        ['paxel', 'Paxel'],
        ['gosend', 'GoSend'],
        ['grabexpress', 'GrabExpress'],
        ['kurir-internal', 'Kurir internal'],
    ];

    /** @var list<array{0: string, 1: string}> */
    public const PLATFORMS = [
        ['instagram', 'Instagram'],
        ['tiktok', 'TikTok'],
        ['youtube', 'YouTube'],
        ['facebook', 'Facebook'],
        ['x', 'X (Twitter)'],
        ['threads', 'Threads'],
        ['shopee', 'Shopee'],
        ['tokopedia', 'Tokopedia'],
        ['lemon8', 'Lemon8'],
    ];

    /** @var list<array{0: string, 1: string}> */
    public const CONTENT_FORMATS = [
        ['video-pendek', 'Video pendek (Reels/TikTok/Shorts)'],
        ['video-panjang', 'Video panjang'],
        ['feed-foto', 'Feed foto'],
        ['carousel', 'Carousel'],
        ['story', 'Story'],
        ['live', 'Live streaming'],
        ['ulasan-produk', 'Ulasan produk marketplace'],
        ['artikel', 'Artikel / blog'],
    ];

    /** @var list<array{0: string, 1: string}> */
    public const NICHES = [
        ['beauty', 'Beauty'],
        ['skincare', 'Skincare'],
        ['fashion', 'Fashion'],
        ['food-beverage', 'Food & Beverage'],
        ['lifestyle', 'Lifestyle'],
        ['parenting', 'Parenting & Keluarga'],
        ['health-fitness', 'Kesehatan & Kebugaran'],
        ['tech-gadget', 'Teknologi & Gadget'],
        ['travel', 'Travel'],
        ['home-living', 'Home & Living'],
        ['gaming', 'Gaming'],
        ['education', 'Edukasi'],
        ['entertainment', 'Hiburan & Komedi'],
    ];

    /**
     * Dokumen wajib dikosongkan sampai Finance memutuskan OI-16.
     *
     * @var list<array{0: string, 1: string}>
     */
    public const PAYMENT_TYPES = [
        ['fee-kol', 'Fee KOL'],
        ['komisi-affiliate', 'Komisi affiliate'],
        ['penggantian-biaya', 'Penggantian biaya'],
        ['lainnya', 'Lainnya'],
    ];

    public function run(): void
    {
        $this->seed(Courier::class, self::COURIERS);
        $this->seed(Platform::class, self::PLATFORMS);
        $this->seed(ContentFormat::class, self::CONTENT_FORMATS);
        $this->seed(Niche::class, self::NICHES);
        $this->seed(PaymentType::class, self::PAYMENT_TYPES, ['required_document_categories' => []]);
    }

    /**
     * @param  class-string<MasterDataModel>  $model
     * @param  list<array{0: string, 1: string}>  $rows
     * @param  array<string, mixed>  $defaults
     */
    private function seed(string $model, array $rows, array $defaults = []): void
    {
        foreach ($rows as [$code, $name]) {
            $model::query()->firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true, ...$defaults]);
        }
    }
}
