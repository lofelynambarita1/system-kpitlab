<?php

namespace App\Policies;

use App\Models\MasterBobotKpi;
use App\Models\User;

class MasterBobotKpiPolicy
{
    private function canManage(User $user): bool
    {
        return $user->status_akun === 'aktif' && $user->isAdmin() && $user->hasPermissionTo('data_master_kpi.update');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, MasterBobotKpi $masterBobotKpi): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, MasterBobotKpi $masterBobotKpi): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, MasterBobotKpi $masterBobotKpi): bool
    {
        return false;
    }
}
