<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class InspectorSeeder extends Seeder
{
    public function run(): void
    {
        // No defaults: a missing value stops the seeder with a clear message.
        $email = config('seed.inspector_email') ?: throw new RuntimeException('SEED_INSPECTOR_EMAIL is not set in .env');
        $password = config('seed.password') ?: throw new RuntimeException('SEED_PASSWORD is not set in .env');

        if (User::where('email', $email)->exists()) {
            return;
        }

        // Account only: the admin links it to an employee record (region + supervisor) through the API.
        User::forceCreate([
            'name' => 'Inspector',
            'email' => $email,
            'password' => $password,
            'role' => 'inspector',
            'is_active' => true,
            'must_change_password' => true,
        ]);
    }
}
