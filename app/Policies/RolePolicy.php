<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->status_akun !== 'aktif' ? false : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('role_user.manage');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('role_user.manage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Role $role): bool
    {
        return false;
    }

    public function delete(User $user, Role $role): bool
    {
        return false;
    }
}
