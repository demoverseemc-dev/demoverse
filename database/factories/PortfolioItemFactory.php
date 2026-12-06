<?php

namespace Database\Factories;

use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioItem>
 */
class PortfolioItemFactory extends Factory
{
    protected $model = PortfolioItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'image_path' => 'images/artwork/placeholder.svg',
            'created_on' => fake()->dateTimeBetween('-2 years'),
            'is_public' => true,
        ];
    }
}
