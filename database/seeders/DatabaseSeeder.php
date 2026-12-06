<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Model events stay enabled: profiles, settings and slugs are created by model events.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Reference data is always seeded; demo accounts and content only in local and testing.
     */
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}
