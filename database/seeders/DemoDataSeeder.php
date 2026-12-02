<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Employee;
use App\Models\Region;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use RuntimeException;

// Sample data for development only. It is NOT called from DatabaseSeeder.
// Run it by hand: php artisan db:seed --class=DemoDataSeeder
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoDataSeeder must not run in production');
        }

        $password = config('seed.password') ?: throw new RuntimeException('SEED_PASSWORD is not set in .env');
        $region = Region::orderBy('region_id')->first()
            ?? throw new RuntimeException('No regions found: run RegionSeeder first');

        // Order matters because of the foreign keys:
        // users -> employees (supervisor first) -> business -> visit.
        $supervisorUser = $this->user('supervisor@demo.test', 'Demo Supervisor', 'supervisor', $password);
        $inspectorUser = $this->user('inspector@demo.test', 'Demo Inspector', 'inspector', $password);

        $this->employee('SUP-001', $supervisorUser, $region, null, 'Supervisor');
        $this->employee('INS-001', $inspectorUser, $region, 'SUP-001', 'Inspector');

        if (! Business::where('tax_number', 'TAX-0001')->exists()) {
            Business::forceCreate([
                'tax_number' => 'TAX-0001',
                'name' => 'Demo Shop',
                'activity_type' => 'retail',
                'status' => 'active',
                'region_id' => $region->region_id,
            ]);
        }

        if (! Visit::where('tax_number', 'TAX-0001')->where('employee_no', 'INS-001')->exists()) {
            Visit::forceCreate([
                'visit_date' => now()->toDateString(),
                'status' => 'planned',
                'tax_number' => 'TAX-0001',
                'employee_no' => 'INS-001',
            ]);
        }
    }

    private function user(string $email, string $name, string $role, string $password): User
    {
        return User::where('email', $email)->first()
            ?? User::forceCreate([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'is_active' => true,
                'must_change_password' => true,
            ]);
    }

    private function employee(string $no, User $user, Region $region, ?string $supervisorNo, string $title): void
    {
        if (Employee::where('employee_no', $no)->exists()) {
            return;
        }

        Employee::forceCreate([
            'employee_no' => $no,
            'supervisor_no' => $supervisorNo,
            'title' => $title,
            'user_id' => $user->id,
            'region_id' => $region->region_id,
        ]);
    }
}
