<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\KpiHasil;
use App\Models\User;
use App\Support\NumberFormat;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeKpiHasilSummaryWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 12;

    protected ?string $heading = 'KPI Hasil Summary';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ! $user->isAdmin()
            && $user->hasAnyRoleCode(['ROLE_ASSOCIATE', 'ROLE_INTERMEDIATE', 'ROLE_SENIOR', 'ROLE_PRINCIPLE', 'ROLE_LEAD', 'ROLE_LEAD_HR']);
    }

    protected function getStats(): array
    {
        $kpi = $this->activeKpi();
        $summary = collect();

        if ($kpi) {
            $summary = KpiHasil::query()
                ->where('kpi_id', $kpi->id)
                ->selectRaw('jenis_subform, COALESCE(SUM(point), 0) as total_point')
                ->groupBy('jenis_subform')
                ->pluck('total_point', 'jenis_subform');
        }

        return [
            Stat::make('Total Point Jobdesc', NumberFormat::clean($summary['jobdesc'] ?? 0))->color('primary'),
            Stat::make('Total Point CI', NumberFormat::clean($summary['ci'] ?? 0))->color('info'),
            Stat::make('Total Point SD', NumberFormat::clean($summary['sd'] ?? 0))->color('warning'),
            Stat::make('Total Point HRA', NumberFormat::clean($summary['hra'] ?? 0))->color('success'),
        ];
    }

    private function activeKpi(): ?Kpi
    {
        return Kpi::query()
            ->where('employee_id', auth()->id())
            ->whereHas('period', fn ($query) => $query->where('is_active', true))
            ->latest('updated_at')
            ->first();
    }
}
