<?php

namespace Database\Seeders;

use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class ViolationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'عدم وجود رخصة نشاط',
            'عدم إصدار فواتير',
            'التأخر في تقديم الإقرار الضريبي',
            'عدم مسك دفاتر محاسبية',
            'عدم عرض الشهادة الضريبية',
        ];

        foreach ($names as $name) {
            if (! ViolationType::where('name', $name)->exists()) {
                ViolationType::forceCreate(['name' => $name]);
            }
        }
    }
}
