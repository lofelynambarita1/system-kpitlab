<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\User;
use App\Support\NumberFormat;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ManagerTopPerformerWidget extends TableWidget
{
    protected static ?int $sort = 23;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRoleCode('ROLE_MANAGER');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top Performer')
            ->query(fn (): Builder => Kpi::query()
                ->with(['employee', 'period'])
                ->where('status', 'approved')
                ->whereNotNull('total_nilai')
                ->orderByDesc('total_nilai')
                ->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('employee.name')->label('Employee')->searchable(),
                TextColumn::make('period.year')->label('Year'),
                TextColumn::make('period.quarter')->label('Quarter'),
                TextColumn::make('total_nilai')->label('Total Nilai')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('predikat')->label('Predikat')->badge()->placeholder('-'),
            ]);
    }
}
