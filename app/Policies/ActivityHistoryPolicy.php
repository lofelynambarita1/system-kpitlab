<?php

namespace App\Policies;

use App\Models\ActivityHistory;
use App\Models\User;

class ActivityHistoryPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->status_akun !== 'aktif') {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermissionTo('history_kpi.view');
    }

    public function view(User $user, ActivityHistory $activityHistory): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasPermissionTo('history_kpi.view')) {
            return false;
        }

        if ($activityHistory->actor_id === $user->id) {
            return true;
        }

        $kpi = $activityHistory->kpi;

        if (! $kpi) {
            return false;
        }

        return $kpi->employee_id === $user->id
            || $kpi->current_approver_id === $user->id
            || $kpi->reviews()->where('reviewer_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ActivityHistory $activityHistory): bool
    {
        return false;
    }

    public function delete(User $user, ActivityHistory $activityHistory): bool
    {
        return false;
    }
}
