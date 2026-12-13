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
        $plan = [
            ['COL-2026-00001', 'instagram', 'video-pendek', 'Reels review serum', 2, -4, [DeliverableStatus::Published, DeliverableStatus::InReview]],
            ['COL-2026-00001', 'tiktok', 'video-pendek', 'TikTok unboxing', 1, -2, [DeliverableStatus::RevisionRequired]],
            ['COL-2026-00002', 'instagram', 'story', 'Story swipe-up', 3, 2, [DeliverableStatus::InProgress, DeliverableStatus::NotStarted, DeliverableStatus::NotStarted]],
            ['COL-2026-00003', 'youtube', 'video-panjang', 'Video review powerbank', 1, 12, [DeliverableStatus::Approved]],
            ['COL-2026-00003', 'tiktok', 'video-pendek', 'TikTok daily use', 1, -1, [DeliverableStatus::InProgress]],
            ['COL-2026-00005', 'instagram', 'feed-foto', 'Feed sunscreen', 1, -30, [DeliverableStatus::Published]],
        ];

        foreach ($plan as [$reference, $platformCode, $formatCode, $title, $quantity, $days, $targets]) {
            $collab = $collaboration($reference);
            if (! $collab) {
                continue;
            }

            $created = $save->create($collab, [
                'platform_id' => $platform($platformCode),
                'content_format_id' => $format($formatCode),
                'title' => $title,
                'brief' => 'Tampilkan produk di 3 detik pertama, sebut manfaat utama, dan cantumkan kode promo di caption.',
                'deadline' => $today->addDays($days)->toDateString(),
                'quantity' => $quantity,
            ], $admin);

            foreach ($created as $index => $deliverable) {
                $this->advance($change, $deliverable, $targets[$index] ?? DeliverableStatus::NotStarted, $today->addDays($days), $admin);
            }
        }
    }

    /** Link konten tayang yang nyata agar pratinjau galeri bisa dicoba; sisanya link contoh tanpa pratinjau. */
    private const PUBLISHED_URLS = [
        'Feed sunscreen' => 'https://www.instagram.com/reel/DfD3Zb-Me30/',
    ];

    private function advance(ChangeDeliverableStatus $change, Deliverable $deliverable, DeliverableStatus $target, CarbonImmutable $deadline, ?User $admin): void
    {
        $draft = ['draft_url' => 'https://drive.google.com/file/d/demo-'.$deliverable->id];
        $steps = match ($target) {
            DeliverableStatus::NotStarted => [],
            DeliverableStatus::InProgress => [[DeliverableStatus::InProgress, []]],
            DeliverableStatus::InReview => [[DeliverableStatus::InProgress, []], [DeliverableStatus::InReview, $draft]],
            DeliverableStatus::RevisionRequired => [
                [DeliverableStatus::InReview, $draft],
                [DeliverableStatus::RevisionRequired, ['note' => 'Logo produk belum terlihat jelas, mohon tampilkan lebih lama di awal video.']],
            ],
            DeliverableStatus::Approved => [[DeliverableStatus::InReview, $draft], [DeliverableStatus::Approved, []]],
            DeliverableStatus::Published => [
                [DeliverableStatus::InReview, $draft],
                [DeliverableStatus::Approved, []],
                [DeliverableStatus::Published, [
                    'content_url' => self::PUBLISHED_URLS[$deliverable->title] ?? 'https://example.com/konten/demo-'.$deliverable->id,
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
