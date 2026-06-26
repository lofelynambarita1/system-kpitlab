<?php

namespace App\Filament\Widgets;

use App\Models\Role;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class AdminUserPerRoleChartWidget extends ChartWidget
{
    protected static ?int $sort = 31;

    protected ?string $heading = 'User Per Role';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $roles = Role::query()
            ->withCount('users')
            ->whereIn('code', [
                'ROLE_ASSOCIATE',
                'ROLE_INTERMEDIATE',
                'ROLE_SENIOR',
                'ROLE_PRINCIPLE',
                'ROLE_LEAD',
                'ROLE_LEAD_HR',
                'ROLE_MANAGER',
                'ROLE_ADMIN',
            ])
            ->orderBy('id')
            ->get();

        return [
            'datasets' => [[
                'label' => 'User',
                'data' => $roles->pluck('users_count')->map(fn ($count): int => (int) $count)->all(),
                'backgroundColor' => '#f59e0b',
            ]],
            'labels' => $roles->pluck('name')->all(),
        ];
    }
}
