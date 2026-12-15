<?php

namespace Database\Seeders;

use App\Domain\Campaign\Actions\ChangeCampaignStatus;
use App\Domain\Campaign\Actions\SaveCampaign;
use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Actions\ChangeCollaborationStatus;
use App\Domain\Collaboration\Actions\SaveCollaboration;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\ChangeDeliverableStatus;
use App\Domain\Content\Actions\ReviewContentSubmission;
use App\Domain\Content\Actions\SaveDeliverable;
use App\Domain\Content\Actions\SubmitContent;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Courier;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Payment\Actions\MarkTermPaid;
use App\Domain\Payment\Actions\SavePaymentRequest;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Product\Actions\SaveAllocation;
use App\Domain\Product\Models\Product;
use App\Domain\Shipment\Actions\ChangeShipmentStatus;
use App\Domain\Shipment\Actions\ReviewReceiptConfirmation;
use App\Domain\Shipment\Actions\SaveShipment;
use App\Domain\Shipment\Actions\SubmitReceiptConfirmation;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentInvitation;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Database\Seeders\Support\DemoTheme;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Data demo bervolume (± 6 bulan operasional) agar dashboard dan daftar terasa hidup.
 *
 * Setiap kejadian (talent terdaftar, kerja sama dibuat, paket dikirim, draft dikirim,
 * termin dibayar, dst.) dijadwalkan pada tanggalnya lalu dijalankan berurutan dengan
 * waktu sistem dimundurkan ke tanggal tersebut. Semua data dibuat lewat action aplikasi,
 * sehingga relasi, nomor referensi, riwayat status, dan riwayat aktivitas konsisten.
 * Kejadian yang jatuh setelah "sekarang" tidak dijalankan, sehingga kerja sama terbaru
 * berhenti secara alami di tengah proses (dikemas, dalam pengiriman, menunggu review, ...).
 *
 * Isi (produk, campaign, ide konten, link konten) dibaca dari tema di
 * database/seeders/data (bawaan: Little Joy Indonesia). Selain riwayat ±6 bulan,
 * ada campaign dan kerja sama mendatang beserta deadline konten dan jatuh tempo
 * termin 1 sampai 3 bulan ke depan, sehingga grafik dan proyeksi terisi.
 *
 * Berjalan di local, atau di staging bila DEMO_DATA=true; production selalu ditolak:
 * `php artisan db:seed --class=RealisticDemoSeeder`.
 * Email dipalsukan selama seeding: tidak ada email yang terkirim. Notifikasi untuk
 * kejadian 3 hari terakhir disimpan ke database agar lonceng berisi.
 */
class RealisticDemoSeeder extends Seeder
{
    private const SEED = 20261211;

    private const EMAIL_DOMAIN = 'contoh.test';

    /** [nama, email login] PIC tambahan. */
    private const PICS = [
        ['Rina Oktaviani', 'rina@kol.test'],
        ['Bagas Saputra', 'bagas@kol.test'],
        ['Tiara Lestari', 'tiara@kol.test'],
    ];

    private const FIRST_NAMES = [
        'Alya', 'Bella', 'Citra', 'Dinda', 'Eka', 'Farah', 'Gita', 'Hana', 'Intan', 'Jihan', 'Kirana', 'Laras', 'Maya', 'Nabila',
        'Olivia', 'Putri', 'Rani', 'Salsa', 'Tasya', 'Vina', 'Wulan', 'Yuni', 'Zahra', 'Andra', 'Bima', 'Chandra', 'Dafa',
        'Fajar', 'Gilang', 'Hendra', 'Irfan', 'Joko', 'Kenzo', 'Lutfi', 'Naufal', 'Rafi', 'Satria', 'Teguh', 'Yoga', 'Reza',
    ];

    private const LAST_NAMES = [
        'Anggraini', 'Budiman', 'Cahyani', 'Darmawan', 'Effendi', 'Fitriani', 'Gunawan', 'Halim', 'Irawan', 'Kusnadi', 'Lestari',
        'Maharani', 'Nugroho', 'Oktavia', 'Permana', 'Rahmawati', 'Santoso', 'Tanjung', 'Utami', 'Wibowo', 'Yulianti', 'Hakim',
    ];

    /** [kota, provinsi, kode pos] */
    private const CITIES = [
        ['Jakarta Selatan', 'DKI Jakarta', '12730'], ['Jakarta Barat', 'DKI Jakarta', '11530'], ['Bandung', 'Jawa Barat', '40115'],
        ['Bekasi', 'Jawa Barat', '17141'], ['Tangerang Selatan', 'Banten', '15412'], ['Surabaya', 'Jawa Timur', '60241'],
        ['Malang', 'Jawa Timur', '65145'], ['Yogyakarta', 'DI Yogyakarta', '55223'], ['Semarang', 'Jawa Tengah', '50241'],
        ['Medan', 'Sumatera Utara', '20152'], ['Makassar', 'Sulawesi Selatan', '90231'], ['Denpasar', 'Bali', '80234'],
    ];

    private const STREETS = ['Jl. Melati', 'Jl. Kenanga', 'Jl. Cendana', 'Jl. Merpati', 'Jl. Anggrek', 'Jl. Diponegoro', 'Jl. Sudirman', 'Jl. Gatot Subroto', 'Jl. Pahlawan'];

    private const BANKS = ['BCA', 'Mandiri', 'BNI', 'BRI', 'CIMB Niaga', 'Bank Jago', 'SeaBank'];

    /** @var list<array{0: CarbonImmutable, 1: int, 2: User|null, 3: Closure}> */
    private array $events = [];

    private int $sequence = 0;

    private CarbonImmutable $realNow;

    private int $skipped = 0;

    /** @var array<string, int> giliran pemakaian link konten per platform */
    private array $urlTurns = [];

    /** Kejadian sejak waktu ini menyimpan notifikasi sungguhan (database), agar lonceng terasa hidup. */
    private CarbonImmutable $liveNotificationsFrom;

    private bool $notificationsLive = false;

    /** @var array<string, int> */
    private array $skipReasons = [];

    public function run(): void
    {
        if (! DemoTheme::allowed()) {
            $this->command?->warn('Data demo hanya untuk local, atau staging dengan DEMO_DATA=true.');

            return;
        }

        if (Talent::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->exists()) {
            $this->command?->warn('Data demo realistis sudah ada, dilewati.');

            return;
        }

        $admin = User::query()->where('email', 'admin@kol.test')->first();
        $finance = User::query()->where('email', 'finance@kol.test')->first();
        if (! $admin || ! $finance) {
            $this->command?->warn('Jalankan DatabaseSeeder dulu (akun admin & finance belum ada).');

            return;
        }

        mt_srand(self::SEED);
        Notification::fake();
        Mail::fake();
        $this->realNow = CarbonImmutable::now();
        $this->liveNotificationsFrom = $this->realNow->subDays(3)->startOfDay();

        $pics = collect([$admin, ...$this->pics()]);
        $products = $this->products();
        $campaigns = $this->planCampaigns($admin);
        $talents = $this->planTalents($admin);

        foreach ($talents as $talent) {
            $this->planTalentCollaborations($talent, $pics->all(), $campaigns, $products, $finance);
        }
        $this->planUpcomingCollaborations($talents, $pics->all(), $campaigns, $products, $finance);

        // Satu transaksi: bila ada yang gagal, tidak ada data setengah jadi.
        DB::transaction(fn () => $this->runEvents());

        // Pengingat harian (deadline konten, pengiriman macet, jatuh tempo) seperti pagi ini.
        $this->liveNotifications();
        Artisan::call('app:kirim-pengingat');

        $this->command?->info(sprintf(
            'Selesai: %d talent, %d kerja sama, %d pengiriman, %d konten, %d pengajuan.',
            count($talents),
            Collaboration::query()->count(),
            Shipment::query()->count(),
            Deliverable::query()->count(),
            PaymentRequest::query()->count(),
        ).($this->skipped ? " {$this->skipped} langkah dilewati karena aturan bisnis." : ''));

        foreach ($this->skipReasons as $reason => $count) {
            $this->command?->line("  - {$count}× {$reason}");
        }
    }

    // ---------------------------------------------------------------------
    // Persiapan
    // ---------------------------------------------------------------------

    /**
     * @return list<User>
     */
    private function pics(): array
    {
        return array_map(function (array $row) {
            $user = User::query()->firstOrCreate(['email' => $row[1]], [
                'name' => $row[0],
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([Role::Admin->value]);

            return $user;
        }, self::PICS);
    }

    /**
     * @return array<string, list<Product>> produk aktif per kategori
     */
    private function products(): array
    {
        foreach (DemoTheme::get('products') as [$sku, $name, $category, $value, $description, $active]) {
            Product::query()->firstOrCreate(['sku' => $sku], ['name' => $name, 'category' => $category, 'reference_value' => $value, 'description' => $description, 'is_active' => $active]);
        }

        return Product::query()->where('is_active', true)->get()->groupBy('category')->map(fn ($g) => $g->all())->all();
    }

    /**
     * @return list<stdClass> campaign (model diisi saat kejadian dijalankan)
     */
    private function planCampaigns(User $admin): array
    {
        $save = app(SaveCampaign::class);
        $change = app(ChangeCampaignStatus::class);
        $plans = [];

        foreach (DemoTheme::get('campaigns') as [$name, $startOffset, $duration, $objective]) {
            $plan = new stdClass;
            $plan->start = $this->realNow->addDays($startOffset)->startOfDay();
            $plan->end = $plan->start->addDays($duration);
            $plan->upcoming = false;
            $plan->model = null;
            $plans[] = $plan;

            $this->at($plan->start->subDays(12), $admin, function () use ($plan, $save, $name, $objective, $admin) {
                $plan->model = $save->handle(new Campaign, [
                    'name' => $name,
                    'description' => "Campaign {$name}.",
                    'objective' => $objective,
                    'start_date' => $plan->start->toDateString(),
                    'end_date' => $plan->end->toDateString(),
                    'pic_user_id' => $admin->id,
                ]);
            });
            $this->at($plan->start, $admin, fn () => $change->handle($plan->model, CampaignStatus::Active));
            $this->at($plan->end->addDay(), $admin, fn () => $change->handle($plan->model, CampaignStatus::Completed));
        }

        // Campaign mendatang: dibuat beberapa hari lalu, mulai di masa depan (proyeksi).
        foreach (DemoTheme::get('upcoming_campaigns') as [$name, $startOffset, $duration, $objective, $status]) {
            $plan = new stdClass;
            $plan->start = $this->realNow->addDays($startOffset)->startOfDay();
            $plan->end = $plan->start->addDays($duration);
            $plan->upcoming = true;
            $plan->model = null;
            $plans[] = $plan;

            $createdAt = $this->realNow->subDays(mt_rand(4, 9))->setTime(10, mt_rand(0, 59));
            $this->at($createdAt, $admin, function () use ($plan, $save, $name, $objective, $admin) {
                $plan->model = $save->handle(new Campaign, [
                    'name' => $name,
                    'description' => "Campaign {$name}.",
                    'objective' => $objective,
                    'start_date' => $plan->start->toDateString(),
                    'end_date' => $plan->end->toDateString(),
                    'pic_user_id' => $admin->id,
                ]);
            });
            if ($status === 'active') {
                $this->at($createdAt->addDays(2), $admin, fn () => $change->handle($plan->model, CampaignStatus::Active));
            }
        }

        // Campaign demo yang sudah ada ikut dipakai untuk kerja sama terbaru.
        foreach (Campaign::query()->where('status', CampaignStatus::Active->value)->get() as $existing) {
            $plan = new stdClass;
            $plan->start = CarbonImmutable::parse($existing->start_date);
            $plan->end = CarbonImmutable::parse($existing->end_date);
            $plan->upcoming = false;
            $plan->model = $existing;
            $plans[] = $plan;
        }

        return $plans;
    }

    /**
     * @return list<stdClass>
     */
    private function planTalents(User $admin): array
    {
        $niches = Niche::query()->pluck('id', 'code');
        $platforms = Platform::query()->pluck('id', 'code');
        $talentPassword = Hash::make('password');
        $used = [];
        $plans = [];

        for ($i = 0; $i < 56; $i++) {
            do {
                $name = $this->pick(self::FIRST_NAMES).' '.$this->pick(self::LAST_NAMES);
            } while (isset($used[$name]));
            $used[$name] = true;

            $plan = new stdClass;
            $plan->name = $name;
            $plan->handle = Str::of($name)->lower()->replace(' ', '.')->toString();
            $plan->email = $plan->handle.'@'.self::EMAIL_DOMAIN;
            $plan->joined = $this->realNow->subDays(mt_rand(25, 230))->startOfDay();
            $plan->niche = $this->pick(array_keys(DemoTheme::get('niche_categories')));
            $plan->isKol = mt_rand(1, 100) <= 75;
            $plan->isAffiliate = ! $plan->isKol || mt_rand(1, 100) <= 35;
            $roll = mt_rand(1, 100);
            $plan->status = $roll <= 12 ? 'prospect' : ($roll <= 20 ? 'inactive' : 'active');
            // Sebagian talent aktif memakai portal; beberapa lagi baru diundang.
            $portalRoll = mt_rand(1, 100);
            $plan->portal = $plan->status === 'active' && $portalRoll <= 45 ? 'account' : ($plan->status === 'active' && $portalRoll <= 58 ? 'invited' : 'none');
            $plan->bank = [$this->pick(self::BANKS), (string) mt_rand(1_000_000_000, 1_999_999_999), $name];
            $plan->model = null;
            $plan->user = null;
            $plans[] = $plan;

            $this->at($plan->joined, $admin, function () use ($plan, $niches, $platforms) {
                [$city, $province, $postal] = $this->pick(self::CITIES);
                $phone = '08'.mt_rand(11, 59).mt_rand(1000_0000, 9999_9999);
                $talent = Talent::create([
                    'name' => $plan->name,
                    'email' => $plan->email,
                    'phone' => $phone,
                    'is_kol' => $plan->isKol,
                    'is_affiliate' => $plan->isAffiliate,
                    'status' => $plan->status,
                    'bank_name' => $plan->bank[0],
                    'bank_account_number' => $plan->bank[1],
                    'bank_account_holder' => $plan->bank[2],
                ]);
                $extraNiche = $this->pick(DemoTheme::get('extra_niches'));
                $talent->niches()->sync($niches->only(array_unique([$plan->niche, $extraNiche]))->values());

                $base = $plan->isKol ? mt_rand(8, 450) * 1000 : mt_rand(2, 40) * 1000;
                $talent->socialAccounts()->create(['platform_id' => $platforms['tiktok'], 'username' => $plan->handle, 'url' => null, 'followers' => $base]);
                if (mt_rand(1, 100) <= 70) {
                    $talent->socialAccounts()->create(['platform_id' => $platforms['instagram'], 'username' => str_replace('.', '_', $plan->handle), 'url' => null, 'followers' => (int) ($base * mt_rand(30, 120) / 100)]);
                }
                if ($plan->isAffiliate) {
                    $talent->socialAccounts()->create(['platform_id' => $platforms['shopee'], 'username' => str_replace('.', '', $plan->handle), 'url' => null, 'followers' => null]);
                }

                $talent->addresses()->create([
                    'label' => 'Rumah',
                    'recipient_name' => $plan->name,
                    'phone' => $phone,
                    'address_line' => $this->pick(self::STREETS).' No. '.mt_rand(2, 180).', RT 0'.mt_rand(1, 9).'/RW 0'.mt_rand(1, 9),
                    'city' => $city,
                    'province' => $province,
                    'postal_code' => $postal,
                    'is_primary' => true,
                ]);
                $plan->model = $talent;
            });

            if ($plan->portal !== 'none') {
                $invited = $plan->joined->addDays(mt_rand(2, 6));
                // Undangan yang belum dipakai dibuat belakangan agar terlihat "baru dikirim".
                if ($plan->portal === 'invited') {
                    $invited = $this->realNow->subDays(mt_rand(1, 9));
                }
                $this->at($invited, $admin, fn () => $plan->model->invitations()->create([
                    'email' => $plan->email,
                    'token_hash' => TalentInvitation::hashToken(Str::random(64)),
                    'expires_at' => now()->addHours(TalentInvitation::validHours()),
                    'sent_by' => $admin->id,
                ]));
            }

            if ($plan->portal === 'account') {
                $this->at($plan->joined->addDays(mt_rand(7, 10)), null, function () use ($plan, $talentPassword) {
                    $user = User::query()->create(['name' => $plan->name, 'email' => $plan->email, 'password' => $talentPassword, 'email_verified_at' => now()]);
                    $user->syncRoles([Role::Talent->value]);
                    $plan->model->user()->associate($user)->save();
                    $plan->model->invitations()->latest('id')->first()?->forceFill(['accepted_at' => now()])->save();
                    $plan->user = $user;
                });
            }
        }

        return $plans;
    }

    // ---------------------------------------------------------------------
    // Perencanaan kerja sama
    // ---------------------------------------------------------------------

    /**
     * @param  list<User>  $pics
     * @param  list<stdClass>  $campaigns
     * @param  array<string, list<Product>>  $products
     */
    private function planTalentCollaborations(stdClass $talent, array $pics, array $campaigns, array $products, User $finance): void
    {
        if ($talent->status === 'prospect') {
            return;
        }

        $count = $talent->status === 'inactive' ? 1 : mt_rand(1, 4);
        $earliest = $talent->joined->addDays(12);
        $span = max(1, (int) $earliest->diffInDays($this->realNow));
        $starts = [];
        for ($i = 0; $i < $count; $i++) {
            // Lebih rapat ke hari ini: operasional terus bertambah, dan proses terbaru masih berjalan.
            $starts[] = $this->realNow->subDays((int) round($span * (mt_rand(0, 1000) / 1000) ** 1.6))->startOfDay();
            // Lonjakan saat campaign: sebagian kerja sama dimulai di jendela campaign yang sudah berjalan.
            $window = collect($campaigns)->filter(fn ($c) => ! $c->upcoming && $c->start->gte($earliest) && $c->start->lte($this->realNow))->values();
            if ($window->isNotEmpty() && mt_rand(1, 100) <= 30) {
                $c = $window[mt_rand(0, $window->count() - 1)];
                $starts[$i] = $c->start->addDays(mt_rand(0, max(0, min((int) $c->start->diffInDays($c->end), (int) $c->start->diffInDays($this->realNow)))))->startOfDay();
            }
        }
        sort($starts);

        $previousEnd = null;
        foreach ($starts as $start) {
            // Kerja sama berikutnya dimulai setelah yang sebelumnya kira-kira selesai.
            if ($previousEnd && $start->lt($previousEnd) && mt_rand(1, 100) <= 50) {
                $start = $previousEnd->addDays(mt_rand(3, 10));
            }
            if ($start->gt($this->realNow) || ($talent->status === 'inactive' && $start->gt($this->realNow->subDays(60)))) {
                continue;
            }

            $campaign = collect($campaigns)->first(fn ($c) => ! $c->upcoming && $start->betweenIncluded($c->start->subDays(5), $c->end) && mt_rand(1, 100) <= 85);
            $at = $start->setTime(mt_rand(8, 11), mt_rand(0, 59));
            // Kerja sama hari ini dibuat beberapa jam lalu, bukan nanti siang.
            if ($at->gt($this->realNow)) {
                $at = $this->realNow->subMinutes(mt_rand(20, 240));
            }
            $previousEnd = $this->planCollaboration($talent, $at, $this->pick($pics), $campaign, $products, $finance);
        }
    }

    /**
     * Kerja sama untuk campaign mendatang: disepakati beberapa hari terakhir, konten dan
     * pelunasan jatuh di masa campaign (1 sampai 3 bulan ke depan).
     *
     * @param  list<stdClass>  $talents
     * @param  list<User>  $pics
     * @param  list<stdClass>  $campaigns
     * @param  array<string, list<Product>>  $products
     */
    private function planUpcomingCollaborations(array $talents, array $pics, array $campaigns, array $products, User $finance): void
    {
        $active = array_values(array_filter($talents, fn ($t) => $t->status === 'active'));

        foreach (array_filter($campaigns, fn ($c) => $c->upcoming) as $campaign) {
            $chosen = collect($active)->shuffle(mt_rand())->take(mt_rand(4, 6));
            foreach ($chosen as $talent) {
                $start = $this->realNow->subDays(mt_rand(0, 3))->setTime(mt_rand(8, 15), mt_rand(0, 59));
                if ($start->gt($this->realNow)) {
                    $start = $this->realNow->subMinutes(mt_rand(20, 240));
                }
                $this->planCollaboration($talent, $start, $this->pick($pics), $campaign, $products, $finance, upcoming: true);
            }
        }
    }

    /**
     * Menjadwalkan seluruh perjalanan satu kerja sama; mengembalikan perkiraan tanggal selesai.
     *
     * @param  array<string, list<Product>>  $products
     */
    private function planCollaboration(stdClass $talent, CarbonImmutable $start, User $pic, ?stdClass $campaign, array $products, User $finance, bool $upcoming = false): CarbonImmutable
    {
        $type = $talent->isKol ? 'kol' : 'affiliate';
        $c = new stdClass;
        $c->model = null;
        $c->allocations = [];
        $c->deliverables = [];
        $c->hasUnpaid = false;

        $this->at($start, $pic, function () use ($c, $talent, $campaign, $type, $pic) {
            $c->model = app(SaveCollaboration::class)->handle(new Collaboration, [
                'talent_id' => $talent->model->id,
                'campaign_id' => $campaign?->model?->id,
                'type' => $type,
                'agreement_date' => now()->toDateString(),
                'pic_user_id' => $pic->id,
                'notes_for_talent' => $this->pick(DemoTheme::get('notes_for_talent')),
            ]);
        });

        // Produk barter sesuai niche talent.
        $categories = DemoTheme::get('niche_categories')[$talent->niche] ?? array_keys($products);
        $pool = collect($categories)->flatMap(fn ($cat) => $products[$cat] ?? [])->values()->all() ?: collect($products)->flatten()->all();
        $chosen = collect($pool)->shuffle(mt_rand())->take(mt_rand(1, min(3, count($pool))))->all();
        foreach ($chosen as $product) {
            $quantity = mt_rand(1, 3);
            $this->at($start->addMinutes(20), $pic, function () use ($c, $product, $quantity) {
                $c->allocations[] = app(SaveAllocation::class)->handle($c->model, null, ['product_id' => $product->id, 'quantity' => $quantity]);
            });
        }

        // Nasib kerja sama: sebagian kecil masih draft, ditunda, atau batal.
        $fate = mt_rand(1, 100);
        $age = (int) $start->diffInDays($this->realNow);
        if (! $upcoming && $age <= 4 && $fate <= 45) {
            return $start->addDays(5);
        }

        $agreedAt = $start->addDays(1)->setTime(10, mt_rand(0, 59));
        $this->at($agreedAt, $pic, fn () => app(ChangeCollaborationStatus::class)->handle($c->model, CollaborationStatus::Agreed));

        if (! $upcoming && $fate > 96 && $age > 15) {
            $this->at($agreedAt->addDays(mt_rand(3, 8)), $pic, function () use ($c) {
                app(ChangeCollaborationStatus::class)->handle($c->model, CollaborationStatus::Cancelled);
            });

            return $agreedAt->addDays(10);
        }

        $progressAt = $agreedAt->addDays(1)->setTime(9, mt_rand(0, 59));
        $this->at($progressAt, $pic, fn () => app(ChangeCollaborationStatus::class)->handle($c->model, CollaborationStatus::InProgress));

        $receivedOn = $this->planShipment($c, $talent, $pic, $progressAt);
        $deadlineBase = $upcoming ? $campaign->start : null;
        $lastPublished = $this->planDeliverables($c, $talent, $pic, $progressAt, $receivedOn, $deadlineBase);
        $lastPaid = $this->planPayments($c, $talent, $pic, $finance, $progressAt, $lastPublished, $type, $upcoming ? $campaign : null);

        if (! $upcoming && $fate > 92 && $fate <= 96 && $age > 20) {
            $this->at($progressAt->addDays(mt_rand(6, 12)), $pic, fn () => app(ChangeCollaborationStatus::class)->handle($c->model, CollaborationStatus::OnHold));

            return $progressAt->addDays(30);
        }

        $done = $lastPaid ?? $lastPublished;
        if ($done) {
            $this->at($done->addDays(mt_rand(1, 4))->setTime(15, mt_rand(0, 59)), $pic, function () use ($c) {
                if (! $c->hasUnpaid && $c->model->status === CollaborationStatus::InProgress) {
                    app(ChangeCollaborationStatus::class)->handle($c->model, CollaborationStatus::Completed);
                }
            });
        }

        return ($done ?? $progressAt->addDays(30))->addDays(4);
    }

    /**
     * Satu pengiriman berisi semua alokasi. Mengembalikan tanggal diterima (rencana).
     */
    private function planShipment(stdClass $c, stdClass $talent, User $pic, CarbonImmutable $from): CarbonImmutable
    {
        $s = new stdClass;
        $s->model = null;
        $courier = $this->pick(['jne', 'jnt', 'sicepat', 'anteraja', 'ninja', 'spx', 'idexpress']);
        $packedAt = $from->addHours(mt_rand(1, 5));
        $shippedOn = $from->addDays(mt_rand(1, 2))->setTime(mt_rand(13, 16), mt_rand(0, 59));
        $transitDays = mt_rand(2, 5);
        $roll = mt_rand(1, 100);
        $stuck = $roll <= 6;
        $failed = $roll > 6 && $roll <= 11;
        if ($stuck) {
            $transitDays += mt_rand(7, 12);
        }

        $this->at($packedAt, $pic, function () use ($c, $s, $talent, $courier, $pic) {
            $s->model = app(SaveShipment::class)->handle($c->model, null, [
                'courier_id' => (int) Courier::query()->where('code', $courier)->value('id'),
                'talent_address_id' => $talent->model->addresses()->where('is_primary', true)->value('id'),
                'status' => ShipmentStatus::Packing->value,
                'items' => array_map(fn ($a) => ['allocation' => $a->ulid, 'quantity' => $a->quantity], $c->allocations),
            ], $pic);
        });
        $this->at($shippedOn->subHours(mt_rand(3, 20)), $pic, fn () => app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::Ready, [], $pic));
        $this->at($shippedOn, $pic, fn () => app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::InTransit, [
            'awb_number' => strtoupper(substr($courier, 0, 2)).mt_rand(1000_0000, 9999_9999).mt_rand(10, 99),
            'shipped_at' => now()->toDateString(),
        ], $pic));

        if ($failed) {
            $failedAt = $shippedOn->addDays(mt_rand(2, 3))->setTime(17, 10);
            $this->at($failedAt, $pic, fn () => app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::Failed, [
                'note' => $this->pick(['Penerima tidak di tempat, kurir akan mencoba lagi.', 'Alamat kurang lengkap, kurir minta patokan.']),
            ], $pic));
            $shippedOn = $failedAt->addDays(mt_rand(1, 3))->setTime(11, 0);
            $this->at($shippedOn, $pic, fn () => app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::InTransit, ['note' => 'Dikirim ulang setelah konfirmasi alamat dengan talent.'], $pic));
        }

        $receivedOn = $shippedOn->addDays($transitDays)->setTime(mt_rand(10, 19), mt_rand(0, 59));

        if ($talent->portal === 'account') {
            // Talent konfirmasi lewat portal; tim memverifikasi esok harinya.
            $this->at($receivedOn, null, function () use ($s, $talent) {
                if ($talent->user && $s->model->status === ShipmentStatus::InTransit) {
                    Auth::setUser($talent->user);
                    app(SubmitReceiptConfirmation::class)->handle($s->model, ['received_at' => now()->toDateString(), 'note' => $this->pick([null, 'Paket aman, terima kasih!', 'Sudah diterima lengkap.'])], $talent->user);
                }
            });
            $this->at($receivedOn->addDays(mt_rand(1, 3))->setTime(9, mt_rand(0, 59)), $pic, function () use ($s, $pic) {
                $pending = $s->model->receiptConfirmations()->where('status', 'pending')->first();
                if ($pending) {
                    app(ReviewReceiptConfirmation::class)->verify($s->model->refresh(), $pending, $pic);
                } elseif ($s->model->status === ShipmentStatus::InTransit) {
                    app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::Delivered, ['received_at' => now()->subDay()->toDateString()], $pic);
                }
            });
        } else {
            $this->at($receivedOn->addHours(mt_rand(1, 20)), $pic, fn () => app(ChangeShipmentStatus::class)->handle($s->model, ShipmentStatus::Delivered, [
                'received_at' => $receivedOn->toDateString(),
            ], $pic));
        }

        return $receivedOn->startOfDay();
    }

    /**
     * Konten: dikerjakan setelah produk diterima, draft, review (kadang revisi), lalu tayang.
     * Mengembalikan tanggal tayang terakhir (rencana) atau null bila tidak ada konten.
     */
    private function planDeliverables(stdClass $c, stdClass $talent, User $pic, CarbonImmutable $from, CarbonImmutable $receivedOn, ?CarbonImmutable $deadlineBase = null): ?CarbonImmutable
    {
        $ideasByGroup = DemoTheme::get('content_ideas');
        $group = match (true) {
            in_array($talent->niche, ['parenting', 'education', 'health-fitness'], true) => 'parenting',
            $talent->niche === 'food-beverage' => 'food',
            default => 'general',
        };
        $ideas = collect($ideasByGroup[$group] ?? $ideasByGroup['general'])->shuffle(mt_rand())->take(mt_rand(1, 3))->all();
        $diligent = mt_rand(1, 100) <= 75;
        $last = null;

        foreach ($ideas as $index => [$platform, $format, $titlePattern]) {
            $d = new stdClass;
            $d->model = null;
            // Konten campaign mendatang tayang saat campaign berjalan (deadline sampai ±2 bulan ke depan).
            $deadline = $deadlineBase
                ? $deadlineBase->max($receivedOn)->addDays(mt_rand(3, 20) + $index * 4)
                : $receivedOn->addDays(mt_rand(10, 21) + $index * 4);
            $createdAt = $from->addMinutes(40 + $index);

            $this->at($createdAt, $pic, function () use ($c, $d, $platform, $format, $titlePattern, $deadline, $pic) {
                $product = $c->allocations[0]->product->name ?? 'produk';
                $d->model = app(SaveDeliverable::class)->create($c->model, [
                    'platform_id' => (int) Platform::query()->where('code', $platform)->value('id'),
                    'content_format_id' => (int) ContentFormat::query()->where('code', $format)->value('id'),
                    'title' => sprintf($titlePattern, $product),
                    'brief' => DemoTheme::get('brief'),
                    'deadline' => $deadline->toDateString(),
                    'quantity' => 1,
                ], $pic)[0];
            });

            $late = ! $deadlineBase && ! $diligent && mt_rand(1, 100) <= 60;
            $startWork = $receivedOn->addDays(mt_rand(1, 3))->setTime(mt_rand(9, 20), mt_rand(0, 59));
            $draftAt = $late ? $deadline->addDays(mt_rand(0, 3)) : $deadline->subDays(mt_rand(4, 8));
            $draftAt = $draftAt->max($startWork->addDay())->setTime(mt_rand(10, 22), mt_rand(0, 59));
            $revision = mt_rand(1, 100) <= 25;
            $approvedAt = $draftAt->addDays(mt_rand(1, 2))->setTime(mt_rand(9, 16), mt_rand(0, 59));
            $user = $talent->portal === 'account';

            $this->at($startWork, $pic, function () use ($d, $pic) {
                app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::InProgress, [], $pic);
            });

            $this->at($draftAt, null, fn () => $this->sendDraft($d, $talent, $pic, $c));

            if ($revision) {
                $revisionAt = $approvedAt;
                $this->at($revisionAt, $pic, fn () => app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::RevisionRequired, [
                    'note' => $this->pick(DemoTheme::get('revision_notes')),
                ], $pic));
                $redraftAt = $revisionAt->addDays(mt_rand(1, 3))->setTime(mt_rand(10, 22), 0);
                $this->at($redraftAt, null, fn () => $this->sendDraft($d, $talent, $pic, $c));
                $approvedAt = $redraftAt->addDays(1)->setTime(mt_rand(9, 16), mt_rand(0, 59));
            }

            $this->at($approvedAt, $pic, function () use ($d, $pic) {
                $pending = $d->model->submissions()->where('status', 'pending')->first();
                $pending
                    ? app(ReviewContentSubmission::class)->accept($d->model, $pending, $pic)
                    : app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::Approved, [], $pic);
            });

            $publishedOn = $approvedAt->addDays(mt_rand(1, 3))->setTime(mt_rand(17, 21), 0);
            $url = $this->contentUrl($platform);
            if ($user) {
                $this->at($publishedOn->addHours(1), null, function () use ($d, $talent, $url, $publishedOn) {
                    Auth::setUser($talent->user);
                    app(SubmitContent::class)->final($d->model, ['url' => $url, 'published_at' => $publishedOn->toDateString()], $talent->user);
                });
                $verifiedAt = $publishedOn->addDays(1)->setTime(mt_rand(9, 15), mt_rand(0, 59));
                $this->at($verifiedAt, $pic, function () use ($d, $pic) {
                    $pending = $d->model->submissions()->where('status', 'pending')->where('type', 'final')->first();
                    if ($pending) {
                        app(ReviewContentSubmission::class)->accept($d->model, $pending, $pic);
                    }
                });
                $last = max($last, $verifiedAt->startOfDay());
            } else {
                // Sebagian konten dijadwalkan dulu sebelum tayang.
                if (mt_rand(1, 100) <= 40) {
                    $this->at($approvedAt->addHours(mt_rand(2, 6)), $pic, fn () => app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::Scheduled, [
                        'note' => 'Dijadwalkan tayang '.$publishedOn->translatedFormat('j M Y'),
                    ], $pic));
                }
                $this->at($publishedOn->addHours(14), $pic, fn () => app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::Published, [
                    'content_url' => $url,
                    'published_at' => $publishedOn->toDateString(),
                ], $pic));
                $last = max($last, $publishedOn->addDay()->startOfDay());
            }
        }

        return $last;
    }

    private function sendDraft(stdClass $d, stdClass $talent, User $pic, stdClass $c): void
    {
        $url = 'https://drive.google.com/file/d/'.Str::random(24).'/view';
        if ($talent->portal === 'account' && $talent->user) {
            Auth::setUser($talent->user);
            app(SubmitContent::class)->draft($d->model, ['url' => $url, 'note' => $this->pick([null, ...DemoTheme::get('drafts')])], $talent->user);

            return;
        }

        Auth::setUser($pic);
        app(ChangeDeliverableStatus::class)->handle($d->model, DeliverableStatus::InReview, ['draft_url' => $url, 'note' => 'Draft diterima lewat WhatsApp'], $pic);
    }

    /**
     * KOL: fee dua termin (DP & pelunasan setelah konten tayang). Affiliate: komisi sekali bayar.
     * Mengembalikan tanggal pembayaran terakhir (rencana).
     */
    private function planPayments(stdClass $c, stdClass $talent, User $pic, User $finance, CarbonImmutable $from, ?CarbonImmutable $lastPublished, string $type, ?stdClass $upcomingCampaign = null): ?CarbonImmutable
    {
        $p = new stdClass;
        $p->model = null;
        $contentDone = $lastPublished ?? $from->addDays(30);

        if ($upcomingCampaign) {
            // Kerja sama campaign mendatang: tiga termin sampai setelah campaign selesai.
            $fee = mt_rand(6, 30) * 250_000;
            $dp = (int) round($fee * 0.3 / 50_000) * 50_000;
            $second = (int) round($fee * 0.3 / 50_000) * 50_000;
            $terms = [
                ['DP', $dp, $from->addDays(mt_rand(3, 6))],
                ['Termin 2', $second, $upcomingCampaign->start->addDays(7)],
                ['Pelunasan', $fee - $dp - $second, $upcomingCampaign->end->addDays(14)],
            ];
            $typeCode = 'fee-kol';
            $reason = 'Fee konten campaign sesuai kesepakatan kerja sama.';
            $createdAt = $from->addHours(3);
        } elseif ($type === 'kol') {
            $fee = mt_rand(3, 30) * 250_000;
            $dp = (int) round($fee / 2 / 50_000) * 50_000;
            $terms = [
                ['DP', $dp, $from->addDays(5)],
                ['Pelunasan', $fee - $dp, $contentDone->addDays(7)],
            ];
            $typeCode = 'fee-kol';
            $reason = 'Fee konten sesuai kesepakatan kerja sama.';
            $createdAt = $from->addHours(3);
        } else {
            $commission = mt_rand(4, 40) * 50_000;
            $terms = [['Komisi periode', $commission, $contentDone->addDays(10)]];
            $typeCode = 'komisi-affiliate';
            $reason = 'Komisi affiliate dari penjualan link talent.';
            $createdAt = $contentDone->addDays(3)->setTime(10, 0);
        }

        $this->at($createdAt, $pic, function () use ($p, $c, $pic, $terms, $typeCode, $reason, $talent) {
            $p->model = app(SavePaymentRequest::class)->create($c->model, [
                'payment_type_id' => (int) PaymentType::query()->where('code', $typeCode)->value('id'),
                'reason' => $reason,
                'recipient_name' => $talent->name,
                'bank_name' => $talent->bank[0],
                'bank_account_number' => $talent->bank[1],
                'bank_account_holder' => $talent->bank[2],
                'terms' => array_map(fn ($t) => ['name' => $t[0], 'amount' => $t[1], 'due_date' => $t[2]->toDateString()], $terms),
            ], [], $pic);
        });

        // Finance kadang meninggalkan catatan; sebagian dibalas Admin.
        if (mt_rand(1, 100) <= 15) {
            $noteAt = $createdAt->addDays(1)->setTime(14, mt_rand(0, 59));
            $this->at($noteAt, $finance, fn () => $p->model->notes()->create(['author_id' => $finance->id, 'body' => $this->pick([
                'Mohon lampirkan invoice dari talent.', 'Nama pemilik rekening berbeda dengan nama talent, mohon dicek.', 'Apakah DP sudah disetujui atasan?',
            ])]));
            if (mt_rand(1, 100) <= 50) {
                $this->at($noteAt->addDays(1), $pic, fn () => $p->model->notes()->create(['author_id' => $pic->id, 'body' => 'Sudah dikonfirmasi ke talent, data sudah benar.']));
            }
        }

        $last = null;
        foreach ($terms as $index => [, , $due]) {
            // Sebagian termin yang baru lewat jatuh tempo belum sempat dibayar Finance
            // (penanda "lewat jatuh tempo" dan pengingat N-19 punya isi).
            if ($due->lt($this->realNow) && $due->gt($this->realNow->subDays(35)) && mt_rand(1, 100) <= 30) {
                $c->hasUnpaid = true;

                break;
            }

            $paidOn = $due->addDays(mt_rand(-2, 3))->max($createdAt->addDay())->setTime(mt_rand(10, 16), mt_rand(0, 59));
            $this->at($paidOn, $finance, function () use ($p, $index, $finance, $paidOn) {
                $term = $p->model->terms()->orderBy('sequence')->skip($index)->first();
                app(MarkTermPaid::class)->handle($term, [
                    'paid_at' => $paidOn->toDateString(),
                    'payment_reference' => 'TRF'.$paidOn->format('ymd').mt_rand(100, 999),
                ], $finance);
            });
            $last = $paidOn->startOfDay();
        }

        return $last;
    }

    /** Link konten tayang: post asli dari tema dipakai bergiliran; platform lain memakai link contoh. */
    private function contentUrl(string $platform): string
    {
        $pool = DemoTheme::get('content_urls')[$platform] ?? [];
        if ($pool !== []) {
            $turn = $this->urlTurns[$platform] ?? 0;
            $this->urlTurns[$platform] = $turn + 1;

            return $pool[$turn % count($pool)];
        }

        $id = Str::random(11);

        return match ($platform) {
            'tiktok' => 'https://www.tiktok.com/@demo/video/'.mt_rand(7_300_000_000, 7_399_999_999).mt_rand(100_000_000, 999_999_999),
            'youtube' => 'https://www.youtube.com/watch?v='.$id,
            'shopee' => 'https://shopee.co.id/product/'.mt_rand(10_000, 99_999).'/'.mt_rand(1_000_000, 9_999_999),
            default => 'https://www.instagram.com/p/'.$id.'/',
        };
    }

    // ---------------------------------------------------------------------
    // Mesin kejadian
    // ---------------------------------------------------------------------

    private function at(CarbonImmutable $when, ?User $actor, Closure $callback): void
    {
        $this->events[] = [$when, $this->sequence++, $actor, $callback];
    }

    private function runEvents(): void
    {
        usort($this->events, fn ($a, $b) => [$a[0]->getTimestamp(), $a[1]] <=> [$b[0]->getTimestamp(), $b[1]]);

        foreach ($this->events as [$when, , $actor, $callback]) {
            if ($when->gt($this->realNow)) {
                continue;
            }

            if (! $this->notificationsLive && $when->gte($this->liveNotificationsFrom)) {
                $this->liveNotifications();
            }

            Carbon::setTestNow($when);
            CarbonImmutable::setTestNow($when);
            $actor ? Auth::setUser($actor) : Auth::forgetGuards();

            try {
                $callback();
            } catch (ValidationException $e) {
                // Langkah yang tidak sah karena kondisi sebelumnya berbeda (mis. sudah ditunda) dilewati.
                $this->skipped++;
                $this->skipReasons[$e->getMessage()] = ($this->skipReasons[$e->getMessage()] ?? 0) + 1;
            }
        }

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        Auth::forgetGuards();
    }

    /**
     * Notifikasi berikutnya disimpan sungguhan (channel database). Email tetap palsu.
     */
    private function liveNotifications(): void
    {
        if ($this->notificationsLive) {
            return;
        }

        Notification::swap(new ChannelManager(app()));
        $this->notificationsLive = true;
    }

    /**
     * @template T
     *
     * @param  array<array-key, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }
}
