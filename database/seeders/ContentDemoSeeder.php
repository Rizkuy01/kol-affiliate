<?php

namespace Database\Seeders;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Actions\ChangeDeliverableStatus;
use App\Domain\Content\Actions\SaveDeliverable;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Platform;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\DemoTheme;
use Illuminate\Database\Seeder;

/**
 * Contoh konten untuk kerja sama demo: sudah tayang, menunggu review, perlu revisi,
 * terlambat, mendekati deadline, dan belum mulai.
 */
class ContentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Deliverable::query()->exists()) {
            return;
        }

        $admin = User::query()->where('email', 'admin@kol.test')->first();
        $save = app(SaveDeliverable::class);
        $change = app(ChangeDeliverableStatus::class);
        $platform = fn (string $code) => (int) Platform::query()->where('code', $code)->value('id');
        $format = fn (string $code) => (int) ContentFormat::query()->where('code', $code)->value('id');
        $collaboration = fn (string $reference) => Collaboration::query()->where('reference_no', $reference)->first();
        $today = Deliverable::today();

        // [kerja sama, platform, format, judul, jumlah, deadline (hari dari sekarang), status akhir tiap item]
        $plan = DemoTheme::get('demo_content');
        $this->urls = DemoTheme::get('content_urls');

        foreach ($plan as [$reference, $platformCode, $formatCode, $title, $quantity, $days, $targets]) {
            $collab = $collaboration($reference);
            if (! $collab) {
                continue;
            }

            $created = $save->create($collab, [
                'platform_id' => $platform($platformCode),
                'content_format_id' => $format($formatCode),
                'title' => $title,
                'brief' => DemoTheme::get('brief'),
                'deadline' => $today->addDays($days)->toDateString(),
                'quantity' => $quantity,
            ], $admin);

            foreach ($created as $index => $deliverable) {
                $target = isset($targets[$index]) ? DeliverableStatus::from($targets[$index]) : DeliverableStatus::NotStarted;
                $this->advance($change, $deliverable, $target, $today->addDays($days), $admin, $platformCode);
            }
        }
    }

    /** @var array<string, list<string>> link konten tayang asli dari tema, dipakai bergiliran */
    private array $urls = [];

    /** @var array<string, int> */
    private array $used = [];

    private function publishedUrl(string $platform, int $id): string
    {
        $pool = $this->urls[$platform] ?? [];
        if ($pool === []) {
            return "https://example.com/konten/demo-{$id}";
        }
        $index = ($this->used[$platform] ?? 0) % count($pool);
        $this->used[$platform] = ($this->used[$platform] ?? 0) + 1;

        return $pool[$index];
    }

    private function advance(ChangeDeliverableStatus $change, Deliverable $deliverable, DeliverableStatus $target, CarbonImmutable $deadline, ?User $admin, string $platform): void
    {
        $draft = ['draft_url' => 'https://drive.google.com/file/d/demo-'.$deliverable->id];
        $steps = match ($target) {
            DeliverableStatus::NotStarted => [],
            DeliverableStatus::InProgress => [[DeliverableStatus::InProgress, []]],
            DeliverableStatus::InReview => [[DeliverableStatus::InProgress, []], [DeliverableStatus::InReview, $draft]],
            DeliverableStatus::RevisionRequired => [
                [DeliverableStatus::InReview, $draft],
                [DeliverableStatus::RevisionRequired, ['note' => DemoTheme::get('revision_notes')[0]]],
            ],
            DeliverableStatus::Approved => [[DeliverableStatus::InReview, $draft], [DeliverableStatus::Approved, []]],
            DeliverableStatus::Published => [
                [DeliverableStatus::InReview, $draft],
                [DeliverableStatus::Approved, []],
                [DeliverableStatus::Published, [
                    'content_url' => $this->publishedUrl($platform, $deliverable->id),
                    'published_at' => $deadline->subDay()->toDateString(),
                ]],
            ],
            default => [],
        };

        foreach ($steps as [$status, $data]) {
            $change->handle($deliverable, $status, $data, $admin);
        }
    }
}
