<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // No defaults: a missing value stops the seeder with a clear message.
        $email = config('seed.email') ?: throw new RuntimeException('SEED_ADMIN_EMAIL is not set in .env');
        $password = config('seed.password') ?: throw new RuntimeException('SEED_PASSWORD is not set in .env');

        if (User::where('email', $email)->exists()) {
            return;
        }

        // role is not in $fillable on purpose, so forceCreate is used here.
        // The password is hashed by the 'hashed' cast on the User model.
        User::forceCreate([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => true,
        ]);
    }
}
