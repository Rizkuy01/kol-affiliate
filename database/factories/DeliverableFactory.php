<?php

namespace Database\Factories;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Domain\MasterData\Models\ContentFormat;
use App\Domain\MasterData\Models\Platform;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deliverable>
 */
class DeliverableFactory extends Factory
{
    protected $model = Deliverable::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collaboration_id' => fn () => Collaboration::factory()->status(CollaborationStatus::InProgress)->create()->id,
            'platform_id' => fn () => Platform::query()->firstOrCreate(['code' => 'instagram'], ['name' => 'Instagram', 'is_active' => true])->id,
            'content_format_id' => fn () => ContentFormat::query()->firstOrCreate(['code' => 'video-pendek'], ['name' => 'Video pendek', 'is_active' => true])->id,
            'title' => 'Reels #'.fake()->numberBetween(1, 9),
            'brief' => fake()->sentence(),
            'deadline' => Deliverable::today()->addDays(10),
            'status' => DeliverableStatus::NotStarted,
            'last_status_changed_at' => CarbonImmutable::now(),
        ];
    }

    public function status(DeliverableStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'draft_url' => in_array($status, [DeliverableStatus::InReview, DeliverableStatus::Approved, DeliverableStatus::Scheduled, DeliverableStatus::Published], true)
                ? 'https://drive.google.com/file/d/'.fake()->bothify('????????')
                : null,
            'content_url' => $status === DeliverableStatus::Published ? 'https://www.instagram.com/reel/'.fake()->bothify('??????????') : null,
            'published_at' => $status === DeliverableStatus::Published ? Deliverable::today()->subDay() : null,
            'verified_at' => $status === DeliverableStatus::Published ? CarbonImmutable::now() : null,
        ]);
    }

    /** Deadline relatif terhadap hari ini (WIB); negatif = sudah lewat. */
    public function deadlineIn(int $days): static
    {
        return $this->state(fn () => ['deadline' => Deliverable::today()->addDays($days)]);
    }
}
