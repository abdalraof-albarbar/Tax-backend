<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Only one admin and one inspector account.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            InspectorSeeder::class,
        ]);
    }
}
