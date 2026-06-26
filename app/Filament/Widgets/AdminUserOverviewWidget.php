<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminUserOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 30;

    protected ?string $heading = 'Admin User Overview';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    protected function getStats(): array
    {
        $counts = User::query()
            ->selectRaw('status_akun, COUNT(*) as aggregate')
            ->groupBy('status_akun')
            ->pluck('aggregate', 'status_akun');

        return [
            Stat::make('Total User', (int) $counts->sum())->color('primary'),
            Stat::make('User Aktif', (int) ($counts['aktif'] ?? 0))->color('success'),
            Stat::make('User Nonaktif', (int) ($counts['nonaktif'] ?? 0))->color('danger'),
        ];
    }
}
