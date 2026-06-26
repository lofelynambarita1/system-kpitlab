<?php

namespace App\Policies;

use App\Models\Kpi;
use App\Models\User;

class KpiPolicy
{
    private const KPI_OWNER_ROLES = [
        'ROLE_ASSOCIATE',
        'ROLE_INTERMEDIATE',
        'ROLE_SENIOR',
        'ROLE_PRINCIPLE',
        'ROLE_LEAD',
        'ROLE_LEAD_HR',
    ];

    public function before(User $user, string $ability): ?bool
    {
        if ($user->status_akun !== 'aktif') {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermissionTo('kpi.view_own');
    }

    public function view(User $user, Kpi $kpi): bool
    {
        return $user->isAdmin()
            || $this->isOwner($user, $kpi)
            || $this->isCurrentApprover($user, $kpi);
    }

    public function create(User $user): bool
    {
        return ! $user->isAdmin() && $user->hasPermissionTo('kpi.create') && $user->hasAnyRoleCode(self::KPI_OWNER_ROLES);
    }

    public function update(User $user, Kpi $kpi): bool
    {
        return $this->isOwner($user, $kpi)
            && $user->hasPermissionTo('kpi.update_draft')
            && in_array($kpi->status, ['draft', 'need_revision'], true);
    }

    public function delete(User $user, Kpi $kpi): bool
    {
        return false;
    }

    public function submit(User $user, Kpi $kpi): bool
    {
        return $this->isOwner($user, $kpi)
            && $user->hasPermissionTo('kpi.submit')
            && in_array($kpi->status, ['draft', 'need_revision'], true);
    }

    public function export(User $user): bool
    {
        return $user->hasRoleCode('ROLE_MANAGER') && $user->hasPermissionTo('export_kpi.generate');
    }

    private function isOwner(User $user, Kpi $kpi): bool
    {
        return $kpi->employee_id === $user->id;
    }

    private function isCurrentApprover(User $user, Kpi $kpi): bool
    {
        return $kpi->current_approver_id === $user->id && $kpi->status === 'submitted';
    }

    private function hasReviewed(User $user, Kpi $kpi): bool
    {
        return $kpi->reviews()->where('reviewer_id', $user->id)->exists();
    }
}
