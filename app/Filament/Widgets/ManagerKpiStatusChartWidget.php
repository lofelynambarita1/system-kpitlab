<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class ManagerKpiStatusChartWidget extends ChartWidget
{
    protected static ?int $sort = 21;

    protected ?string $heading = 'KPI By Status';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRoleCode('ROLE_MANAGER');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $statuses = ['draft', 'submitted', 'need_revision', 'approved'];
        $counts = Kpi::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'datasets' => [[
                'label' => 'KPI',
                'data' => array_map(fn (string $status): int => (int) ($counts[$status] ?? 0), $statuses),
                'backgroundColor' => ['#9ca3af', '#f59e0b', '#ef4444', '#22c55e'],
            ]],
            'labels' => ['Draft', 'Submitted', 'Need Revision', 'Approved'],
        ];
    }
}
