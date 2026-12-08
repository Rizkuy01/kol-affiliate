<?php

namespace Database\Factories;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Support\ReferenceNumber;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Collaboration>
 */
class CollaborationFactory extends Factory
{
    protected $model = Collaboration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_no' => fn () => ReferenceNumber::next('COL', 5),
            'talent_id' => fn () => Talent::factory()->create()->id,
            'campaign_id' => null,
            'type' => CollaborationType::Kol,
            'agreement_date' => now()->subDays(fake()->numberBetween(0, 20))->toDateString(),
            'pic_user_id' => fn () => User::factory()->role(Role::Admin)->create()->id,
            'status' => CollaborationStatus::Draft,
        ];
    }

    public function status(CollaborationStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
