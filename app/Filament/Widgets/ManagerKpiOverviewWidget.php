<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ManagerKpiOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    protected ?string $heading = 'Manager KPI Overview';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRoleCode('ROLE_MANAGER');
    }

    protected function getStats(): array
    {
        $counts = Kpi::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            Stat::make('Total KPI', (int) $counts->sum())->color('primary'),
            Stat::make('KPI Draft', (int) ($counts['draft'] ?? 0))->color('gray'),
            Stat::make('KPI Submitted', (int) ($counts['submitted'] ?? 0))->color('warning'),
            Stat::make('KPI Need Revision', (int) ($counts['need_revision'] ?? 0))->color('danger'),
            Stat::make('KPI Approved', (int) ($counts['approved'] ?? 0))->color('success'),
            Stat::make('Approval Queue', Kpi::query()->where('status', 'submitted')->where('current_approver_id', auth()->id())->count())->color('info'),
        ];
    }
}
