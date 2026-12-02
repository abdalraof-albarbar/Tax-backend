<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Reference data and the first admin only. Sample data is in DemoDataSeeder.
     */
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            ViolationTypeSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
