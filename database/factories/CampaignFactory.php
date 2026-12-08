<?php

namespace Database\Factories;

use App\Domain\Campaign\Enums\CampaignStatus;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Shared\Support\ReferenceNumber;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->subDays(fake()->numberBetween(0, 30))->startOfDay();

        return [
            'code' => fn () => ReferenceNumber::next('CMP', 3),
            'name' => 'Campaign '.fake()->words(2, true),
            'description' => fake()->sentence(),
            'objective' => fake()->sentence(),
            'start_date' => $start,
            'end_date' => $start->copy()->addDays(fake()->numberBetween(7, 60)),
            'pic_user_id' => fn () => User::factory()->role(Role::Admin)->create()->id,
            'status' => CampaignStatus::Draft,
        ];
    }

    public function status(CampaignStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
