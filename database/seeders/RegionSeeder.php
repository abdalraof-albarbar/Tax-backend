<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'طرابلس', 'بنغازي', 'مصراتة', 'الزاوية', 'سبها',
            'البيضاء', 'طبرق', 'زليتن', 'سرت', 'الخمس',
        ];

        foreach ($names as $name) {
            // Safe to run many times: a region that exists is skipped.
            if (! Region::where('name', $name)->exists()) {
                Region::forceCreate(['name' => $name]);
            }
        }
    }
}
