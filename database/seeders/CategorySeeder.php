<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Platform categories (real reference data, not demo content). Safe to run in production.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Game Development', 'slug' => 'game-development', 'icon' => 'gamepad-2', 'description' => 'Indie games, prototypes, jams and tools.'],
            ['name' => 'Animation', 'slug' => 'animation', 'icon' => 'clapperboard', 'description' => '2D and 3D animation, shorts and motion work.'],
            ['name' => 'Illustration', 'slug' => 'illustration', 'icon' => 'brush', 'description' => 'Character art, key art, concept and comics.'],
            ['name' => '3D Art', 'slug' => '3d-art', 'icon' => 'box', 'description' => 'Modeling, sculpting, environments and props.'],
            ['name' => 'UI/UX Design', 'slug' => 'ui-ux-design', 'icon' => 'pen-tool', 'description' => 'Game UI, interfaces and product design.'],
        ];

        foreach ($categories as $index => $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category + ['sort_order' => $index]);
        }
    }
}
