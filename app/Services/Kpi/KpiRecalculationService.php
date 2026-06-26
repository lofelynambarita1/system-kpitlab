<?php

namespace App\Services\Kpi;

use App\Models\Kpi;
use App\Models\User;
use App\Services\History\ActivityHistoryService;
use Illuminate\Support\Facades\Log;
use Throwable;

class KpiRecalculationService
{
    public function __construct(
        private readonly KpiCalculationService $calculationService,
        private readonly ActivityHistoryService $activityHistoryService,
    ) {}

    /**
     * @return array{total:int,success:int,failed:int}
     */
    public function recalculateEditableKpis(User $actor): array
    {
        $summary = [
            'total' => 0,
            'success' => 0,
            'failed' => 0,
        ];

        Kpi::query()
            ->whereIn('status', ['draft', 'need_revision', 'submitted'])
            ->orderBy('id')
            ->each(function (Kpi $kpi) use ($actor, &$summary): void {
                $summary['total']++;
                $oldValues = $this->snapshot($kpi->fresh() ?? $kpi);

                try {
                    $recalculatedKpi = $this->calculationService->recalculate($kpi);
                    $newValues = $this->snapshot($recalculatedKpi);

                    if ($oldValues !== $newValues) {
                        $this->activityHistoryService->log(
                            actor: $actor,
                            action: 'kpi.recalculated.data_master',
                            kpi: $recalculatedKpi,
                            entity: $recalculatedKpi,
                            oldValues: $oldValues,
                            newValues: $newValues,
                            description: "KPI dihitung ulang dari perubahan data master oleh {$actor->name}."
                        );
                    }

                    $summary['success']++;
                } catch (Throwable $exception) {
    $summary['failed']++;

    Log::warning('KPI recalculation failed from data master.', [
        'kpi_id' => $kpi->id,
        'actor_id' => $actor->id,
        'error' => $exception->getMessage(),
    ]);
}
            });

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Kpi $kpi): array
    {
        $kpi->loadMissing('hasil');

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
            'hasil' => $kpi->hasil
                ->sortBy('id')
                ->values()
                ->map(fn ($hasil): array => [
                    'id' => $hasil->id,
                    'jenis_subform' => $hasil->jenis_subform,
                    'koefisien' => $hasil->koefisien,
                    'jumlah_koefisien' => $hasil->jumlah_koefisien,
                    'mandays' => $hasil->mandays,
                    'total_mandays_penugasan' => $hasil->total_mandays_penugasan,
                    'point' => $hasil->point,
                ])
                ->all(),
        ];
    }
}
