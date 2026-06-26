<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->status_akun !== 'aktif' ? false : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('role_user.manage');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('role_user.manage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Permission $permission): bool
    {
        return false;
    }

    public function delete(User $user, Permission $permission): bool
    {
        return false;
    }
}
