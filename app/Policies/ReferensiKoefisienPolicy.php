<?php

namespace App\Policies;

use App\Models\ReferensiKoefisien;
use App\Models\User;

class ReferensiKoefisienPolicy
{
    private function canManage(User $user): bool
    {
        return $user->status_akun === 'aktif' && $user->isAdmin() && $user->hasPermissionTo('data_master_kpi.update');
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, ReferensiKoefisien $referensiKoefisien): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, ReferensiKoefisien $referensiKoefisien): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, ReferensiKoefisien $referensiKoefisien): bool
    {
        return false;
    }
}
