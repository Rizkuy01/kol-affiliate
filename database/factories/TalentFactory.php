<?php

namespace Database\Factories;

use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Talent>
 */
class TalentFactory extends Factory
{
    protected $model = Talent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->unique()->numerify('##########'),
            'is_kol' => true,
            'is_affiliate' => fake()->boolean(),
            'status' => TalentStatus::Active,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
    }
}
