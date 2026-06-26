<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'ROLE_ASSOCIATE', 'name' => 'Associate', 'group_actor' => 'Employee', 'alur_submit_kpi' => 'Lead → Lead HR → Manager', 'urutan_approval' => 1, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_INTERMEDIATE', 'name' => 'Intermediate', 'group_actor' => 'Employee', 'alur_submit_kpi' => 'Lead → Lead HR → Manager', 'urutan_approval' => 1, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_SENIOR', 'name' => 'Senior', 'group_actor' => 'Employee', 'alur_submit_kpi' => 'Lead → Lead HR → Manager', 'urutan_approval' => 1, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_PRINCIPLE', 'name' => 'Principle', 'group_actor' => 'Employee', 'alur_submit_kpi' => 'Lead HR → Manager', 'urutan_approval' => 2, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_LEAD', 'name' => 'Lead', 'group_actor' => 'Reviewer', 'alur_submit_kpi' => 'Lead HR → Manager', 'urutan_approval' => 1, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_LEAD_HR', 'name' => 'Lead HR', 'group_actor' => 'Reviewer', 'alur_submit_kpi' => 'Manager', 'urutan_approval' => 2, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_MANAGER', 'name' => 'Manager', 'group_actor' => 'Reviewer', 'alur_submit_kpi' => null, 'urutan_approval' => 3, 'terlibat_penilaian' => true],
            ['code' => 'ROLE_ADMIN', 'name' => 'Admin', 'group_actor' => 'Admin', 'alur_submit_kpi' => null, 'urutan_approval' => null, 'terlibat_penilaian' => false],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['code' => $role['code']], $role);
        }
    }
}
