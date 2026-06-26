<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            MasterPerilakuSeeder::class,
            MasterPerilakuTemplateSeeder::class,
            KpiPeriodSeeder::class,
            MasterKonfigurasiKpiSeeder::class,
            MasterBobotKpiSeeder::class,
            MasterPredikatKinerjaSeeder::class,
            ReferensiKoefisienSeeder::class,
        ]);
    }
}
