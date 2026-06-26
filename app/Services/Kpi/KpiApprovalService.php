<?php

namespace App\Services\Kpi;

use App\Models\Kpi;
use App\Models\ReviewKpi;
use App\Models\User;
use App\Notifications\KpiApprovedNotification;
use App\Notifications\KpiPendingApprovalNotification;
use App\Notifications\KpiSubmittedNotification;
use App\Services\History\ActivityHistoryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KpiApprovalService
{
    public function __construct(
        private readonly KpiCalculationService $calculationService,
        private readonly ActivityHistoryService $activityHistoryService,
    ) {}

    public function submit(Kpi $kpi, User $actor): Kpi
    {
        return DB::transaction(function () use ($kpi, $actor): Kpi {
            $kpi = $this->lockKpi($kpi);

            if ($kpi->employee_id !== $actor->id) {
                throw new AuthorizationException('Hanya owner KPI yang boleh submit KPI.');
            }

            if (! in_array($kpi->status, ['draft', 'need_revision'], true)) {
                throw new InvalidArgumentException('KPI hanya dapat disubmit dari status draft atau need_revision.');
            }

            $oldSnapshot = $this->kpiSnapshot($kpi);
            $approver = $this->resolveFirstApprover($kpi);

            if (! $approver) {
                throw new InvalidArgumentException('Approver pertama KPI tidak ditemukan.');
            }

            $this->calculationService->recalculate($kpi);
            $kpi = $this->lockKpi($kpi);

            $kpi->forceFill([
                'status' => 'submitted',
                'submitted_at' => now(),
                'current_approver_id' => $approver->id,
                'approved_at' => null,
            ])->save();

            $kpi = $kpi->refresh();
            $history = $this->activityHistoryService->logKpiSubmitted($actor, $kpi);
            $history->forceFill(['old_values' => $oldSnapshot])->save();

            $actor->notify(new KpiSubmittedNotification($kpi));
            $approver->notify(new KpiPendingApprovalNotification($kpi));

            return $kpi;
        });
    }

    public function approve(Kpi $kpi, User $reviewer, ?string $komentar = null): Kpi
    {
        return DB::transaction(function () use ($kpi, $reviewer, $komentar): Kpi {
            $kpi = $this->lockKpi($kpi);
            $this->ensureCurrentApprover($kpi, $reviewer);

            $reviewLevel = $this->getReviewLevel($reviewer);
            $nextApprover = $this->resolveNextApprover($kpi, $reviewer);

            $this->createReviewLog($kpi, $reviewer, $reviewLevel, $komentar, 'approved');

            if ($reviewLevel === 'manager') {
                $kpi->forceFill([
                    'status' => 'approved',
                    'current_approver_id' => null,
                    'approved_at' => now(),
                ])->save();
            } else {
                if (! $nextApprover) {
                    throw new InvalidArgumentException('Approver berikutnya KPI tidak ditemukan.');
                }

                $kpi->forceFill([
                    'status' => 'submitted',
                    'current_approver_id' => $nextApprover->id,
                    'approved_at' => null,
                ])->save();
            }

            $kpi = $kpi->refresh();
            $this->activityHistoryService->logKpiApproved($reviewer, $kpi, $reviewLevel, $komentar);

            $employee = $kpi->employee;
            if ($employee instanceof User) {
                $employee->notify(new KpiApprovedNotification($kpi, self::reviewerRoleLabel($reviewer->role?->code)));
            }

            if ($nextApprover instanceof User) {
                $nextApprover->notify(new KpiPendingApprovalNotification($kpi));
            }

            return $kpi;
        });
    }

    public function adminOverrideApprove(Kpi $kpi, User $admin, string $alasan): Kpi
    {
        return DB::transaction(function () use ($kpi, $admin, $alasan): Kpi {
            $alasan = trim($alasan);

            if (! $admin->isAdmin()) {
                throw new AuthorizationException('Hanya Admin yang boleh melakukan override approval KPI.');
            }

            if ($alasan === '') {
                throw new InvalidArgumentException('Alasan override wajib diisi.');
            }

            $kpi = $this->lockKpi($kpi);
            if ($kpi->status !== 'submitted') {
                throw new InvalidArgumentException('Admin override hanya dapat dilakukan pada KPI submitted.');
            }

            $oldSnapshot = $this->kpiSnapshot($kpi);
            $this->calculationService->recalculate($kpi);
            $kpi = $this->lockKpi($kpi);
            $kpi->forceFill([
                'status' => 'approved',
                'current_approver_id' => null,
                'approved_at' => now(),
            ])->save();

            $kpi = $kpi->refresh();
            $this->activityHistoryService->log(
                actor: $admin,
                action: 'kpi.admin_override_approved',
                kpi: $kpi,
                entity: $kpi,
                oldValues: $oldSnapshot,
                newValues: $this->kpiSnapshot($kpi) + ['alasan' => $alasan],
                description: "KPI disetujui melalui Admin Override oleh {$admin->name}. Alasan: {$alasan}"
            );

            return $kpi;
        });
    }

    public function adminOverrideReject(Kpi $kpi, User $admin, string $alasan): Kpi
    {
        return DB::transaction(function () use ($kpi, $admin, $alasan): Kpi {
            $alasan = trim($alasan);

            if (! $admin->isAdmin()) {
                throw new AuthorizationException('Hanya Admin yang boleh melakukan override reject KPI.');
            }

            if ($alasan === '') {
                throw new InvalidArgumentException('Alasan override wajib diisi.');
            }

            $kpi = $this->lockKpi($kpi);
            if ($kpi->status !== 'submitted') {
                throw new InvalidArgumentException('Admin override hanya dapat dilakukan pada KPI submitted.');
            }

            $oldSnapshot = $this->kpiSnapshot($kpi);
            $kpi->forceFill([
                'status' => 'need_revision',
                'current_approver_id' => null,
                'approved_at' => null,
            ])->save();

            $kpi = $kpi->refresh();
            $this->activityHistoryService->log(
                actor: $admin,
                action: 'kpi.admin_override_rejected',
                kpi: $kpi,
                entity: $kpi,
                oldValues: $oldSnapshot,
                newValues: $this->kpiSnapshot($kpi) + ['alasan' => $alasan],
                description: "KPI ditolak melalui Admin Override oleh {$admin->name}. Alasan: {$alasan}"
            );

            return $kpi;
        });
    }

    public function reject(Kpi $kpi, User $reviewer, string $komentar): Kpi
    {
        return DB::transaction(function () use ($kpi, $reviewer, $komentar): Kpi {
            $komentar = trim($komentar);

            if ($komentar === '') {
                throw new InvalidArgumentException('Komentar reject wajib diisi.');
            }

            $kpi = $this->lockKpi($kpi);
            $this->ensureCurrentApprover($kpi, $reviewer);

            $reviewLevel = $this->getReviewLevel($reviewer);

            $this->createReviewLog($kpi, $reviewer, $reviewLevel, $komentar, 'rejected');

            $kpi->forceFill([
                'status' => 'need_revision',
                // Null agar UI tidak menampilkan waiting reviewer saat KPI sedang direvisi.
                // Submit ulang akan selalu memulai dari resolveFirstApprover().
                'current_approver_id' => null,
                'approved_at' => null,
            ])->save();

            $kpi = $kpi->refresh();
            $this->activityHistoryService->logKpiRejected($reviewer, $kpi, $reviewLevel, $komentar);

            return $kpi;
        });
    }

    public function resolveFirstApprover(Kpi $kpi): ?User
    {
        $kpi->loadMissing('employee.role', 'employee.atasan.role');
        $employee = $kpi->employee;
        $ownerRoleCode = $employee?->role?->code;

        return match ($ownerRoleCode) {
            'ROLE_ASSOCIATE', 'ROLE_INTERMEDIATE', 'ROLE_SENIOR' => $this->resolveApproverByRoleCode($kpi, 'ROLE_LEAD'),
            'ROLE_LEAD', 'ROLE_PRINCIPLE' => $this->resolveApproverByRoleCode($kpi, 'ROLE_LEAD_HR'),
            'ROLE_LEAD_HR' => $this->resolveApproverByRoleCode($kpi, 'ROLE_MANAGER'),
            'ROLE_MANAGER', 'ROLE_ADMIN' => null,
            default => null,
        };
    }

    public function resolveNextApprover(Kpi $kpi, User $reviewer): ?User
    {
        return match ($this->getReviewLevel($reviewer)) {
            'lead' => $this->resolveApproverFromUserAtasan($reviewer, 'ROLE_LEAD_HR'),
            'lead_hr' => $this->resolveApproverFromUserAtasan($reviewer, 'ROLE_MANAGER'),
            'manager' => null,
            default => null,
        };
    }

    public function getReviewLevel(User $reviewer): string
    {
        return match ($reviewer->role?->code) {
            'ROLE_LEAD' => 'lead',
            'ROLE_LEAD_HR' => 'lead_hr',
            'ROLE_MANAGER' => 'manager',
            default => throw new InvalidArgumentException('Reviewer tidak memiliki role approval KPI yang valid.'),
        };
    }
    private static function reviewerRoleLabel(?string $roleCode): string
    {
        return match ($roleCode) {
            'ROLE_LEAD' => 'Lead',
            'ROLE_LEAD_HR' => 'Lead HR',
            'ROLE_MANAGER' => 'Manager',
            default => 'Reviewer',
        };
    }
    private function ensureCurrentApprover(Kpi $kpi, User $reviewer): void
    {
        if ($kpi->status !== 'submitted') {
            throw new InvalidArgumentException('KPI hanya dapat direview saat status submitted.');
        }

        if ($kpi->current_approver_id !== $reviewer->id) {
            throw new AuthorizationException('Hanya current approver yang boleh melakukan review KPI.');
        }
    }

    private function createReviewLog(Kpi $kpi, User $reviewer, string $reviewLevel, ?string $komentar, string $keputusan): ReviewKpi
    {
        return ReviewKpi::query()->create([
            'kpi_id' => $kpi->id,
            'reviewer_id' => $reviewer->id,
            'review_level' => $reviewLevel,
            'komentar' => $komentar,
            'keputusan' => $keputusan,
            'review_date' => now(),
        ]);
    }

    private function resolveApproverByRoleCode(Kpi $kpi, string $roleCode): ?User
    {
        $kpi->loadMissing('employee.atasan.role');

        return $this->resolveApproverFromUserAtasan($kpi->employee, $roleCode);
    }

    private function resolveApproverFromUserAtasan(?User $user, string $roleCode): ?User
    {
        if (! $user instanceof User) {
            return null;
        }

        $user->loadMissing('atasan.role');
        $atasan = $user->atasan;

        if (! $atasan instanceof User) {
            return null;
        }

        if ($atasan->status_akun !== 'aktif') {
            return null;
        }

        if ($atasan->role?->code !== $roleCode) {
            return null;
        }

        return $atasan;
    }

    /**
     * @return array<string, mixed>
     */
    private function kpiSnapshot(Kpi $kpi): array
    {
        return [
            'id' => $kpi->id,
            'employee_id' => $kpi->employee_id,
            'kpi_period_id' => $kpi->kpi_period_id,
            'current_approver_id' => $kpi->current_approver_id,
            'status' => $kpi->status,
            'total_cuti' => $kpi->total_cuti,
            'hari_kerja_efektif' => $kpi->hari_kerja_efektif,
            'target_point_minimal' => $kpi->target_point_minimal,
            'total_nilai' => $kpi->total_nilai,
            'predikat' => $kpi->predikat,
            'submitted_at' => $kpi->submitted_at,
            'approved_at' => $kpi->approved_at,
        ];
    }

    private function lockKpi(Kpi $kpi): Kpi
    {
        return Kpi::query()
            ->whereKey($kpi->id)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
