<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\User;
use App\Support\NumberFormat;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeKpiOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $heading = 'KPI Saya';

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
        $period = $kpi?->period ?? KpiPeriod::query()->where('is_active', true)->first();

        return [
            Stat::make('Status KPI Aktif', $kpi?->status ? str($kpi->status)->headline()->toString() : '-')->color('primary'),
            Stat::make('Quarter Aktif', $period ? "{$period->quarter} - {$period->year}" : '-')->color('info'),
            Stat::make('Total Nilai', $kpi?->total_nilai !== null ? NumberFormat::clean($kpi->total_nilai) : '-')->color('success'),
            Stat::make('Predikat', $kpi?->predikat ?? '-')->color('warning'),
        ];
    }

    private function activeKpi(): ?Kpi
    {
        return Kpi::query()
            ->with('period')
            ->where('employee_id', auth()->id())
            ->whereHas('period', fn ($query) => $query->where('is_active', true))
            ->latest('updated_at')
            ->first();
    }
}
