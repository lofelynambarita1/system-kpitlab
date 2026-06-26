<?php

namespace Database\Seeders;

use App\Models\KpiPeriod;
use Illuminate\Database\Seeder;

class KpiPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;

        $periods = [
            ['quarter' => 'Q1', 'start_date' => "$year-01-01", 'end_date' => "$year-03-31", 'auto_submit_deadline' => "$year-04-14"],
            ['quarter' => 'Q2', 'start_date' => "$year-04-01", 'end_date' => "$year-06-30", 'auto_submit_deadline' => "$year-07-14"],
            ['quarter' => 'Q3', 'start_date' => "$year-07-01", 'end_date' => "$year-09-30", 'auto_submit_deadline' => "$year-10-14"],
            ['quarter' => 'Q4', 'start_date' => "$year-10-01", 'end_date' => "$year-12-31", 'auto_submit_deadline' => ($year + 1).'-01-14'],
        ];

        foreach ($periods as $period) {
            KpiPeriod::query()->updateOrCreate(
                ['year' => $year, 'quarter' => $period['quarter']],
                $period + ['year' => $year, 'is_active' => $period['quarter'] === 'Q1', 'is_closed' => false]
            );
        }
    }
}
