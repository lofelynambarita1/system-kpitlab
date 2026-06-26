<?php

namespace App\Policies;

use App\Models\MasterKonfigurasiKpi;
use App\Models\User;

class MasterKonfigurasiKpiPolicy
{
    private function canManage(User $user): bool
    {
        return $user->status_akun === 'aktif' && $user->isAdmin() && $user->hasPermissionTo('data_master_kpi.update');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, MasterKonfigurasiKpi $masterKonfigurasiKpi): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, MasterKonfigurasiKpi $masterKonfigurasiKpi): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, MasterKonfigurasiKpi $masterKonfigurasiKpi): bool
    {
        return false;
    }
}
