<?php

namespace App\Filament\Resources\Notifications;

use App\Filament\Resources\Notifications\Pages\ListNotifications;
use App\Filament\Resources\Notifications\Pages\ViewNotification;
use App\Models\DatabaseNotification;
use App\Models\KpiPeriod;
use App\Models\User;
use BackedEnum;
use UnitEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NotificationResource extends Resource
{
    protected static ?string $model = DatabaseNotification::class;

    protected static BackedEnum | string | null $navigationIcon = 'heroicon-o-bell';

    protected static string | UnitEnum | null $navigationGroup = 'KPI';

    protected static ?string $modelLabel = 'Notification';

    protected static ?string $pluralModelLabel = 'Notifications';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->status_akun === 'aktif'
            && ($user->isAdmin() || $user->hasPermissionTo('notification.view'));
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('notifiable');

        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        return $query
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Diterima')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('message')
                    ->label('Pesan')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('kpi_description')
                    ->label('Quarter')
                    ->sortable(),
                TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable(),
                TextColumn::make('action_type')
                    ->label('Tipe')
                    ->sortable(),
                TextColumn::make('employee_name')
                    ->label('Employee')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('quarter')
                    ->label('Quarter')
                    ->options([
                        '1' => 'Q1',
                        '2' => 'Q2',
                        '3' => 'Q3',
                        '4' => 'Q4',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['quarter'] ?? null, fn (Builder $query, string $quarter): Builder => $query->where('data->quarter', $quarter))),
                SelectFilter::make('year')
                    ->label('Tahun')
                    ->options(fn (): array => KpiPeriod::query()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['year'] ?? null, fn (Builder $query, string $year): Builder => $query->where('data->year', $year))),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotifications::route('/'),
            'view' => ViewNotification::route('/{record}'),
        ];
    }
}
