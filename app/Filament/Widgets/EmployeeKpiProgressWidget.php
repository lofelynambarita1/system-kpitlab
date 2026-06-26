<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeKpiProgressWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 11;

    protected ?string $heading = 'Progress KPI';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ! $user->isAdmin()
            && $user->hasAnyRoleCode(['ROLE_ASSOCIATE', 'ROLE_INTERMEDIATE', 'ROLE_SENIOR', 'ROLE_PRINCIPLE', 'ROLE_LEAD', 'ROLE_LEAD_HR']);
    }

    protected function getStats(): array
    {
        $counts = Kpi::query()
            ->where('employee_id', auth()->id())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            Stat::make('Draft', (int) ($counts['draft'] ?? 0))->color('gray'),
            Stat::make('Submitted', (int) ($counts['submitted'] ?? 0))->color('warning'),
            Stat::make('Need Revision', (int) ($counts['need_revision'] ?? 0))->color('danger'),
            Stat::make('Approved', (int) ($counts['approved'] ?? 0))->color('success'),
        ];
    }
}
