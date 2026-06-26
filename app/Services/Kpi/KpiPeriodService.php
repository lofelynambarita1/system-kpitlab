<?php

namespace App\Services\Kpi;

use App\Models\KpiPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class KpiPeriodService
{
    /**
     * @return array{can_close:bool,draft_count:int,submitted_count:int,need_revision_count:int,reason:?string}
     */
    public function evaluateClosure(KpiPeriod $period): array
    {
        $draftCount = $period->kpis()
            ->where('status', 'draft')
            ->count();

        $submittedCount = $period->kpis()
            ->where('status', 'submitted')
            ->count();

        $needRevisionCount = $period->kpis()
            ->where('status', 'need_revision')
            ->count();

        $deadlinePassed = $period->auto_submit_deadline?->lt(today()) ?? false;

        if (! $deadlinePassed) {
            return [
                'can_close' => false,
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'need_revision_count' => $needRevisionCount,
                'reason' => 'Auto submit deadline belum lewat.',
            ];
        }

        if ($draftCount > 0) {
            return [
                'can_close' => false,
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'need_revision_count' => $needRevisionCount,
                'reason' => 'Masih ada KPI draft.',
            ];
        }

        if ($submittedCount > 0) {
            return [
                'can_close' => false,
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'need_revision_count' => $needRevisionCount,
                'reason' => 'Masih ada KPI submitted yang menunggu approval.',
            ];
        }

        if ($needRevisionCount > 0) {
            return [
                'can_close' => false,
                'draft_count' => $draftCount,
                'submitted_count' => $submittedCount,
                'need_revision_count' => $needRevisionCount,
                'reason' => 'Masih ada KPI need revision.',
            ];
        }

        return [
            'can_close' => true,
            'draft_count' => 0,
            'submitted_count' => 0,
            'need_revision_count' => 0,
            'reason' => null,
        ];
    }

    public function canClose(KpiPeriod $period): bool
    {
        return $this->evaluateClosure($period)['can_close'];
    }

    public function close(KpiPeriod $period): KpiPeriod
    {
        return DB::transaction(function () use ($period): KpiPeriod {
            /** @var KpiPeriod $period */
            $period = KpiPeriod::query()
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            $evaluation = $this->evaluateClosure($period);

            if (! $evaluation['can_close']) {
                throw new \InvalidArgumentException($evaluation['reason'] ?? 'Periode KPI belum dapat ditutup.');
            }

            $period->forceFill([
                'is_closed' => true,
                'is_active' => false,
            ])->save();

            return $period->refresh();
        });
    }

    public function closablePeriodsQuery(): Builder
    {
        return KpiPeriod::query()
            ->where('is_closed', false)
            ->whereDate('auto_submit_deadline', '<', today())
            ->orderBy('year')
            ->orderBy('quarter');
    }
}
