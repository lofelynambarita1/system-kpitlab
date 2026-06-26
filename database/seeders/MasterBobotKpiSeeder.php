<?php

namespace Database\Seeders;

use App\Models\MasterBobotKpi;
use Illuminate\Database\Seeder;

class MasterBobotKpiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['kode' => 'jobdesc', 'nama' => 'Jobdesc', 'persentase' => 85.00],
            ['kode' => 'sd', 'nama' => 'Self Development', 'persentase' => 5.00],
            ['kode' => 'hra', 'nama' => 'HR Activity', 'persentase' => 5.00],
            ['kode' => 'ci', 'nama' => 'Continuous Improvement', 'persentase' => 5.00],
        ];

        foreach ($items as $item) {
            MasterBobotKpi::query()->updateOrCreate(
                ['kode' => $item['kode'], 'version' => 1],
                $item + ['aktif' => true, 'effective_from' => null, 'effective_until' => null]
            );
        }
    }
}
