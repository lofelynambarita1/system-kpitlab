<?php

namespace App\Services\History;

use App\Models\ActivityHistory;
use App\Models\Kpi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityHistoryService
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        User $actor,
        string $action,
        ?Kpi $kpi = null,
        ?Model $entity = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $description = null,
    ): ActivityHistory {
        return ActivityHistory::query()->create([
            'actor_id' => $actor->id,
            'kpi_id' => $kpi?->id,
            'entity_type' => $entity ? $entity::class : ($kpi ? Kpi::class : 'system'),
            'entity_id' => $entity?->getKey() ?? $kpi?->id,
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'request_id' => request()?->headers->get('X-Request-ID') ?: (string) Str::uuid(),
            'created_at' => now(),
        ]);
    }

    public function logKpiCreated(User $actor, Kpi $kpi): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'kpi.created',
            kpi: $kpi,
            entity: $kpi,
            oldValues: [],
            newValues: $this->onlyKpiSnapshot($kpi),
            description: "KPI dibuat oleh {$actor->name}."
        );
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function logKpiUpdated(User $actor, Kpi $kpi, array $oldValues, array $newValues): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'kpi.updated',
            kpi: $kpi,
            entity: $kpi,
            oldValues: $oldValues,
            newValues: $newValues,
            description: "KPI draft diperbarui oleh {$actor->name}."
        );
    }

    public function logKpiSubmitted(User $actor, Kpi $kpi): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'kpi.submitted',
            kpi: $kpi,
            entity: $kpi,
            oldValues: [],
            newValues: $this->onlyKpiSnapshot($kpi),
            description: "KPI disubmit oleh {$actor->name}."
        );
    }

    public function logKpiAutoSubmitted(User $actor, Kpi $kpi): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'kpi.auto_submitted',
            kpi: $kpi,
            entity: $kpi,
            oldValues: [],
            newValues: $this->onlyKpiSnapshot($kpi),
            description: 'KPI otomatis disubmit oleh scheduler.'
        );
    }

    public function logKpiApproved(User $actor, Kpi $kpi, string $level, ?string $komentar = null): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: "kpi.approved.{$level}",
            kpi: $kpi,
            entity: $kpi,
            oldValues: [],
            newValues: $this->onlyKpiSnapshot($kpi) + [
                'review_level' => $level,
                'komentar' => $komentar,
            ],
            description: "KPI disetujui oleh {$actor->name} pada level {$level}."
        );
    }

    public function logKpiRejected(User $actor, Kpi $kpi, string $level, string $komentar): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: "kpi.rejected.{$level}",
            kpi: $kpi,
            entity: $kpi,
            oldValues: [],
            newValues: $this->onlyKpiSnapshot($kpi) + [
                'review_level' => $level,
                'komentar' => $komentar,
            ],
            description: "KPI ditolak oleh {$actor->name} pada level {$level}."
        );
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function logUserUpdated(User $actor, User $targetUser, array $oldValues, array $newValues): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'user.updated',
            entity: $targetUser,
            oldValues: $oldValues,
            newValues: $newValues,
            description: "User {$targetUser->name} diperbarui oleh {$actor->name}."
        );
    }

    public function logUserDeactivated(User $actor, User $targetUser): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'user.deactivated',
            entity: $targetUser,
            oldValues: ['status_akun' => 'aktif'],
            newValues: ['status_akun' => 'nonaktif'],
            description: "User {$targetUser->name} dinonaktifkan oleh {$actor->name}."
        );
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function logUserImported(User $actor, array $summary = []): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'user.imported',
            oldValues: [],
            newValues: $summary,
            description: "Import user dijalankan oleh {$actor->name}."
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function logKpiExported(User $actor, array $filters = []): ActivityHistory
    {
        return $this->log(
            actor: $actor,
            action: 'kpi.exported',
            oldValues: [],
            newValues: ['filters' => $filters],
            description: "Export KPI dijalankan oleh {$actor->name}."
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function onlyKpiSnapshot(Kpi $kpi): array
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
            'submitted_at' => $kpi->submitted_at?->toISOString(),
            'approved_at' => $kpi->approved_at?->toISOString(),
        ];
    }
}
