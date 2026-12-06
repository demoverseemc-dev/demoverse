<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommissionOffering>
 */
class CommissionOfferingFactory extends Factory
{
    protected $model = CommissionOffering::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'price_min_cents' => 4000,
            'price_max_cents' => 12000,
            'currency' => 'USD',
            'delivery_days' => 14,
            'status' => 'open',
        ];
    }
}
