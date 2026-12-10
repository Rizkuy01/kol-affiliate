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
    /** @var list<array{0: string, 1: string}> */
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
        ['spx', 'SPX Express'],
        ['gosend', 'GoSend'],
        ['grabexpress', 'GrabExpress'],
        ['kurir-internal', 'Kurir internal'],
    ];

    /**
     * Halaman lacak resmi tiap ekspedisi (diperiksa 10 Des 2026). Yang memuat {awb}
     * langsung membuka resi tersebut; yang lain hanya membuka halaman lacak karena
     * situsnya memakai captcha/verifikasi nomor HP, jadi resi disalin ke clipboard.
     * GoSend, GrabExpress, dan kurir internal tidak punya halaman lacak publik.
     * Akan diganti pelacakan lewat API resmi tiap ekspedisi (CourierTracker).
     *
     * @var array<string, string>
     */
    public const TRACKING_URLS = [
        'jne' => 'https://www.jne.co.id/tracking-package',
        'jnt' => 'https://jet.co.id/track',
        'sicepat' => 'https://www.sicepat.com/',
        'anteraja' => 'https://anteraja.id/tracking/{awb}',
        'ninja' => 'https://www.ninjaxpress.co/id-id/tracking?id={awb}',
        'pos' => 'https://www.posindonesia.co.id/id/tracking/{awb}',
        'tiki' => 'https://www.tiki.id/id/track',
        'lion' => 'https://lionparcel.com/track/stt?q={awb}',
        'idexpress' => 'https://idexpress.com/lacak-paket/',
        'sap' => 'https://www.sapx.id/id/cek-awb/{awb}',
        'paxel' => 'https://paxel.co/id/lacak-pengiriman',
        'spx' => 'https://spx.co.id/track?{awb}',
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
        // Hanya mengisi yang masih kosong: template yang sudah diubah Superadmin tidak ditimpa.
        foreach (self::TRACKING_URLS as $code => $url) {
            Courier::query()->where('code', $code)->whereNull('tracking_url_template')->update(['tracking_url_template' => $url]);
        }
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
