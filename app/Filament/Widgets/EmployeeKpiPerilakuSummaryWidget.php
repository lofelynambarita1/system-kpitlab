<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\KpiPerilaku;
use App\Models\User;
use App\Support\NumberFormat;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeKpiPerilakuSummaryWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 13;

    protected ?string $heading = 'KPI Perilaku Summary';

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
        $average = 0.0;
        $count = 0;

        if ($kpi) {
            $average = (float) KpiPerilaku::query()->where('kpi_id', $kpi->id)->avg('score');
            $count = KpiPerilaku::query()->where('kpi_id', $kpi->id)->count();
        }

        return [
            Stat::make('Rata-rata Perilaku', NumberFormat::clean($average))->color('success'),
            Stat::make('Jumlah Aspek Terisi', "{$count} / 14")->color($count === 14 ? 'success' : 'warning'),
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
