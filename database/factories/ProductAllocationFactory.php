<?php

namespace Database\Factories;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAllocation>
 */
class ProductAllocationFactory extends Factory
{
    protected $model = ProductAllocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collaboration_id' => fn () => Collaboration::factory()->create()->id,
            'product_id' => fn () => Product::factory()->create()->id,
            'quantity' => fake()->numberBetween(1, 5),
            'unit_value' => fake()->numberBetween(5, 50) * 10_000,
        ];
    }
}
