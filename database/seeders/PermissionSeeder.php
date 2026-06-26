<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code' => 'dashboard.view', 'name' => 'View Dashboard', 'module' => 'dashboard'],
            ['code' => 'profile.view', 'name' => 'View Profile', 'module' => 'profile'],
            ['code' => 'profile.update_password', 'name' => 'Update Own Password', 'module' => 'profile'],
            ['code' => 'kpi.view_own', 'name' => 'View Own KPI', 'module' => 'kpi'],
            ['code' => 'kpi.create', 'name' => 'Create KPI', 'module' => 'kpi'],
            ['code' => 'kpi.update_draft', 'name' => 'Update Draft or Revision KPI', 'module' => 'kpi'],
            ['code' => 'kpi.submit', 'name' => 'Submit KPI', 'module' => 'kpi'],
            ['code' => 'kpi.admin_override', 'name' => 'Admin Override Approve/Reject KPI', 'module' => 'kpi'],
            ['code' => 'history_kpi.view', 'name' => 'View KPI History', 'module' => 'history'],
            ['code' => 'review_kpi.lead', 'name' => 'Review KPI as Lead', 'module' => 'review'],
            ['code' => 'review_kpi.lead_hr', 'name' => 'Review KPI as Lead HR', 'module' => 'review'],
            ['code' => 'review_kpi.manager', 'name' => 'Review KPI as Manager', 'module' => 'review'],
            ['code' => 'review_kpi.bulk', 'name' => 'Bulk Review KPI', 'module' => 'review'],
            ['code' => 'export_kpi.generate', 'name' => 'Export KPI', 'module' => 'report'],
            ['code' => 'management_user.view', 'name' => 'View User Management', 'module' => 'user'],
            ['code' => 'management_user.create', 'name' => 'Create User', 'module' => 'user'],
            ['code' => 'management_user.update', 'name' => 'Update User', 'module' => 'user'],
            ['code' => 'management_user.delete', 'name' => 'Deactivate User', 'module' => 'user'],
            ['code' => 'management_user.import', 'name' => 'Import User', 'module' => 'user'],
            ['code' => 'role_user.manage', 'name' => 'Manage Role/User Assignment', 'module' => 'user'],
            ['code' => 'data_master_kpi.viewAny', 'name' => 'View Any Data Master KPI', 'module' => 'data_master'],
            ['code' => 'data_master_kpi.view', 'name' => 'View Data Master KPI', 'module' => 'data_master'],
            ['code' => 'data_master_kpi.create', 'name' => 'Create Data Master KPI', 'module' => 'data_master'],
            ['code' => 'data_master_kpi.update', 'name' => 'Update Data Master KPI', 'module' => 'data_master'],
            ['code' => 'data_master_kpi.delete', 'name' => 'Delete Data Master KPI', 'module' => 'data_master'],
            ['code' => 'notification.view', 'name' => 'View Notifications', 'module' => 'notification'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }

        $employeePermissions = [
            'dashboard.view',
            'kpi.view_own',
            'kpi.create',
            'kpi.update_draft',
            'kpi.submit',
            'history_kpi.view',
            'notification.view',
        ];

        $rolePermissions = [
            'ROLE_ASSOCIATE' => $employeePermissions,
            'ROLE_INTERMEDIATE' => $employeePermissions,
            'ROLE_SENIOR' => $employeePermissions,
            'ROLE_PRINCIPLE' => $employeePermissions,
            'ROLE_LEAD' => array_merge($employeePermissions, ['review_kpi.lead', 'review_kpi.bulk']),
            'ROLE_LEAD_HR' => array_merge($employeePermissions, ['review_kpi.lead_hr', 'review_kpi.bulk']),
            'ROLE_MANAGER' => ['dashboard.view', 'history_kpi.view', 'review_kpi.manager', 'review_kpi.bulk', 'export_kpi.generate'],
            'ROLE_ADMIN' => ['dashboard.view', 'profile.view', 'profile.update_password', 'management_user.view', 'management_user.create', 'management_user.update', 'management_user.delete', 'management_user.import', 'role_user.manage', 'data_master_kpi.viewAny', 'data_master_kpi.view', 'data_master_kpi.create', 'data_master_kpi.update', 'data_master_kpi.delete', 'kpi.admin_override', 'notification.view'],

        ];

        foreach ($rolePermissions as $roleCode => $permissionCodes) {
            $role = Role::query()->where('code', $roleCode)->first();
            $ids = Permission::query()->whereIn('code', $permissionCodes)->pluck('id');
            $role?->permissions()->sync($ids);
        }
    }
}
