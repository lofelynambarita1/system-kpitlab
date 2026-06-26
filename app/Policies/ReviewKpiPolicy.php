<?php

namespace App\Policies;

use App\Models\ReviewKpi;
use App\Models\User;

class ReviewKpiPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->status_akun !== 'aktif') {
            return false;
        }

        // Admin final requirement: Admin cannot access Review KPI.
        if ($user->isAdmin()) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRoleCode(['ROLE_LEAD', 'ROLE_LEAD_HR', 'ROLE_MANAGER']);
    }

    public function view(User $user, ReviewKpi $reviewKpi): bool
    {
        return $reviewKpi->reviewer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ReviewKpi $reviewKpi): bool
    {
        return false;
    }

    public function delete(User $user, ReviewKpi $reviewKpi): bool
    {
        return false;
    }

    public function approve(User $user, ReviewKpi $reviewKpi): bool
    {
        return $this->canDecide($user, $reviewKpi);
    }

    public function reject(User $user, ReviewKpi $reviewKpi): bool
    {
        return $this->canDecide($user, $reviewKpi);
    }

    public function bulk(User $user): bool
    {
        return $user->hasPermissionTo('review_kpi.bulk')
            && $user->hasAnyRoleCode(['ROLE_LEAD', 'ROLE_LEAD_HR', 'ROLE_MANAGER']);
    }

    private function canDecide(User $user, ReviewKpi $reviewKpi): bool
    {
        $kpi = $reviewKpi->kpi;

        if (! $kpi || $kpi->status !== 'submitted' || $kpi->current_approver_id !== $user->id) {
            return false;
        }

        return match ($reviewKpi->review_level) {
            'lead' => $user->hasPermissionTo('review_kpi.lead') && $user->hasRoleCode('ROLE_LEAD'),
            'lead_hr' => $user->hasPermissionTo('review_kpi.lead_hr') && $user->hasRoleCode('ROLE_LEAD_HR'),
            'manager' => $user->hasPermissionTo('review_kpi.manager') && $user->hasRoleCode('ROLE_MANAGER'),
            default => false,
        };
    }
}
