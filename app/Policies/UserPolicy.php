<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->status_akun !== 'aktif' ? false : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('management_user.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id || ($user->isAdmin() && $user->hasPermissionTo('management_user.view'));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('management_user.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('management_user.update');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $user->isAdmin() && $user->hasPermissionTo('management_user.delete');
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('management_user.delete');
    }

    public function import(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('management_user.import');
    }

    public function manageRoles(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermissionTo('role_user.manage');
    }
}
