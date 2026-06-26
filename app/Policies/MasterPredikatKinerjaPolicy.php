<?php

namespace App\Policies;

use App\Models\MasterPredikatKinerja;
use App\Models\User;

class MasterPredikatKinerjaPolicy
{
    private function canManage(User $user): bool
    {
        return $user->status_akun === 'aktif' && $user->isAdmin() && $user->hasPermissionTo('data_master_kpi.update');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, MasterPredikatKinerja $masterPredikatKinerja): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, MasterPredikatKinerja $masterPredikatKinerja): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, MasterPredikatKinerja $masterPredikatKinerja): bool
    {
        return false;
    }
}
