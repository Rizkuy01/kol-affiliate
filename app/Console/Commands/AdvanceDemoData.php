<?php

namespace App\Console\Commands;

use App\Domain\Collaboration\Actions\ChangeCollaborationStatus;
use App\Domain\Collaboration\Actions\SaveCollaboration;
use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\ChangeDeliverableStatus;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Payment\Actions\MarkTermPaid;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Models\PaymentTerm;
use App\Domain\Product\Actions\SaveAllocation;
use App\Domain\Product\Models\Product;
use App\Domain\Shipment\Actions\ChangeShipmentStatus;
use App\Domain\Shipment\Enums\ShipmentStatus;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Closure;
use Database\Seeders\Support\DemoTheme;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Memajukan data demo sedikit setiap pagi agar server QA/demo terus terlihat hidup
 * tanpa seeding ulang (keputusan S4). Hanya berjalan bila DEMO_MODE=true dan tidak
 * pernah di production. Semua perubahan lewat action aplikasi, jadi riwayat status,
 * activity log, dan notifikasi tetap konsisten.
 */
class AdvanceDemoData extends Command
{
    protected $signature = 'app:demo-tick {--force : Jalankan walau DEMO_MODE=false (tetap ditolak di production)}';

    protected $description = 'Majukan data demo: paket diterima, draft dikirim, konten tayang, termin dibayar, kerja sama baru';

    /** @var array<string, int> */
    private array $done = [];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Data demo tidak pernah dijalankan di production.');

            return self::FAILURE;
        }

        if (! config('app.demo_mode') && ! $this->option('force')) {
            $this->warn('DEMO_MODE=false, tidak ada yang dijalankan.');

            return self::SUCCESS;
        }

        $admin = User::query()->where('email', 'admin@kol.test')->first();
        $finance = User::query()->where('email', 'finance@kol.test')->first();
        if (! $admin || ! $finance) {
            $this->warn('Akun demo admin@kol.test dan finance@kol.test belum ada; jalankan seeder demo dulu.');

            return self::SUCCESS;
        }

        $this->deliverShipments($admin);
        $this->advanceContent($admin);
        $this->payTerms($finance);
        $this->startCollaborations($admin);

        Auth::forgetGuards();

        foreach ($this->done as $label => $count) {
            $this->line("{$label}: {$count}");
        }
        $this->info('Data demo dimajukan.');

        return self::SUCCESS;
    }

    private function deliverShipments(User $admin): void
    {
        Shipment::query()
            ->where('status', ShipmentStatus::InTransit->value)
            ->where('last_status_changed_at', '<', now()->subDays(2))
            ->inRandomOrder()
            ->limit(4)
            ->get()
            ->each(fn (Shipment $s) => $this->attempt('Paket diterima', $admin, fn () => app(ChangeShipmentStatus::class)->handle($s, ShipmentStatus::Delivered, [
                'received_at' => now()->toDateString(),
            ], $admin)));
    }

    private function advanceContent(User $admin): void
    {
        $change = app(ChangeDeliverableStatus::class);

        Deliverable::query()->where('status', DeliverableStatus::InProgress->value)
            ->where('deadline', '<=', now()->addDays(7)->toDateString())
            ->inRandomOrder()->limit(3)->get()
            ->each(fn (Deliverable $d) => $this->attempt('Draft dikirim', $admin, fn () => $change->handle($d, DeliverableStatus::InReview, [
                'draft_url' => 'https://drive.google.com/file/d/'.Str::random(24).'/view',
                'note' => 'Draft diterima lewat WhatsApp',
            ], $admin)));

        Deliverable::query()->where('status', DeliverableStatus::InReview->value)
            ->where('updated_at', '<', now()->subDay())
            ->inRandomOrder()->limit(2)->get()
            ->each(fn (Deliverable $d) => $this->attempt('Konten disetujui', $admin, fn () => $change->handle($d, DeliverableStatus::Approved, [], $admin)));

        $urls = DemoTheme::get('content_urls');
        Deliverable::query()->with('platform')
            ->whereIn('status', [DeliverableStatus::Approved->value, DeliverableStatus::Scheduled->value])
            ->inRandomOrder()->limit(2)->get()
            ->each(function (Deliverable $d) use ($change, $admin, $urls) {
                $pool = $urls[$d->platform?->code] ?? [];
                $url = $pool !== [] ? $pool[array_rand($pool)] : 'https://example.com/konten/demo-'.$d->id;
                $this->attempt('Konten tayang', $admin, fn () => $change->handle($d, DeliverableStatus::Published, [
                    'content_url' => $url,
                    'published_at' => now()->toDateString(),
                ], $admin));
            });
    }

    private function payTerms(User $finance): void
    {
        PaymentTerm::query()->outstanding()
            ->where('due_date', '<=', PaymentRequest::today()->addDays(2)->toDateString())
            ->inRandomOrder()->limit(3)->get()
            ->each(fn (PaymentTerm $term) => $this->attempt('Termin dibayar', $finance, fn () => app(MarkTermPaid::class)->handle($term, [
                'paid_at' => now()->toDateString(),
                'payment_reference' => 'TRF'.now()->format('ymd').random_int(100, 999),
            ], $finance)));
    }

    private function startCollaborations(User $admin): void
    {
        $categories = DemoTheme::get('niche_categories');

        Talent::query()->with('niches')
            ->where('status', TalentStatus::Active->value)
            ->whereNull('anonymized_at')
            ->whereDoesntHave('collaborations', fn ($c) => $c->whereIn('status', [CollaborationStatus::Draft->value, CollaborationStatus::Agreed->value, CollaborationStatus::InProgress->value]))
            ->inRandomOrder()->limit(random_int(1, 2))->get()
            ->each(function (Talent $talent) use ($admin, $categories) {
                $this->attempt('Kerja sama baru', $admin, function () use ($talent, $admin, $categories) {
                    $collaboration = app(SaveCollaboration::class)->handle(new Collaboration, [
                        'talent_id' => $talent->id,
                        'type' => $talent->is_kol ? 'kol' : 'affiliate',
                        'agreement_date' => now()->toDateString(),
                        'pic_user_id' => $admin->id,
                        'notes_for_talent' => DemoTheme::get('notes_for_talent')[1],
                    ]);

                    $niche = $talent->niches->pluck('code')->first(fn ($code) => isset($categories[$code]));
                    $product = Product::query()->where('is_active', true)
                        ->when($niche, fn ($q) => $q->whereIn('category', $categories[$niche]))
                        ->inRandomOrder()->first();
                    if ($product) {
                        app(SaveAllocation::class)->handle($collaboration, null, ['product_id' => $product->id, 'quantity' => random_int(1, 3)]);
                    }

                    app(ChangeCollaborationStatus::class)->handle($collaboration, CollaborationStatus::Agreed);
                });
            });
    }

    private function attempt(string $label, User $actor, Closure $callback): void
    {
        Auth::setUser($actor);

        try {
            $callback();
            $this->done[$label] = ($this->done[$label] ?? 0) + 1;
        } catch (ValidationException) {
            // Kondisi berubah sejak dipilih (mis. sudah diproses orang lain): lewati.
        } catch (Throwable $e) {
            report($e);
        }
    }
}
