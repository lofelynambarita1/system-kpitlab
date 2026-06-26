<?php

namespace App\Filament\Widgets;

use App\Models\Kpi;
use App\Models\User;
use App\Support\NumberFormat;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ManagerApprovalQueueWidget extends TableWidget
{
    protected static ?int $sort = 22;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRoleCode('ROLE_MANAGER');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Approval Queue')
            ->query(fn (): Builder => Kpi::query()
                ->with(['employee', 'period'])
                ->where('status', 'submitted')
                ->where('current_approver_id', auth()->id())
                ->latest('submitted_at'))
            ->columns([
                TextColumn::make('employee.name')->label('Employee')->searchable(),
                TextColumn::make('period.year')->label('Year')->sortable(),
                TextColumn::make('period.quarter')->label('Quarter')->sortable(),
                TextColumn::make('total_nilai')->label('Total Nilai')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->placeholder('-')->sortable(),
                TextColumn::make('predikat')->label('Predikat')->placeholder('-'),
                TextColumn::make('submitted_at')->label('Submitted At')->dateTime()->sortable(),
            ]);
    }
}
