<?php

namespace App\Filament\Resources\ActivityHistories;

use App\Filament\Resources\ActivityHistories\Pages\ListActivityHistories;
use App\Filament\Resources\ActivityHistories\Pages\ViewActivityHistory;
use App\Models\ActivityHistory;
use App\Models\KpiPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityHistoryResource extends Resource
{
    protected static ?string $model = ActivityHistory::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static string | \UnitEnum | null $navigationGroup = 'KPI';

    protected static ?string $modelLabel = 'Activity History';

    protected static ?string $pluralModelLabel = 'Activity Histories';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->status_akun === 'aktif'
            && ($user->isAdmin() || $user->hasPermissionTo('history_kpi.view'));
    }

    public static function canViewAny(): bool
    {
        return self::canAccess();
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->status_akun !== 'aktif') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->hasPermissionTo('history_kpi.view')) {
            return false;
        }

        if (! $record instanceof ActivityHistory) {
            return false;
        }

        if ($record->actor_id === $user->id) {
            return true;
        }

        $kpi = $record->kpi;

        if (! $kpi) {
            return false;
        }

        return $kpi->employee_id === $user->id
            || $kpi->current_approver_id === $user->id
            || $kpi->reviews()->where('reviewer_id', $user->id)->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['actor', 'kpi.employee', 'kpi.period', 'kpi.reviews'])
            ->latest('created_at');

        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->hasRoleCode('ROLE_MANAGER')) {
            return $query;
        }

        if ($user->hasAnyRoleCode(['ROLE_LEAD', 'ROLE_LEAD_HR'])) {
            return $query->whereHas('kpi', fn (Builder $query) => $query
                ->where('current_approver_id', $user->id)
                ->orWhereHas('reviews', fn (Builder $query) => $query->where('reviewer_id', $user->id)));
        }

        return $query->whereHas('kpi', fn (Builder $query) => $query->where('employee_id', $user->id));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Audit Detail')
                    ->schema([
                        TextEntry::make('actor.name')->label('Actor')->placeholder('-'),
                        TextEntry::make('action')->label('Action')->badge(),
                        TextEntry::make('description')->label('Description')->placeholder('-')->columnSpanFull(),
                        TextEntry::make('created_at')->label('Timestamp')->dateTime(),
                        TextEntry::make('request_id')->label('Request ID')->placeholder('-'),
                        TextEntry::make('ip_address')->label('IP Address')->placeholder('-'),
                    ])
                    ->columns(2),

                Section::make('Old Values')
                    ->schema([
                        TextEntry::make('old_values')
                            ->label('Old Values')
                            ->formatStateUsing(fn ($state): string => self::formatJson($state))
                            ->columnSpanFull(),
                    ]),

                Section::make('New Values')
                    ->schema([
                        TextEntry::make('new_values')
                            ->label('New Values')
                            ->formatStateUsing(fn ($state): string => self::formatJson($state))
                            ->columnSpanFull(),
                    ]),

                Section::make('Related KPI')
                    ->schema([
                        TextEntry::make('kpi.employee.name')->label('Employee')->placeholder('-'),
                        TextEntry::make('kpi.period.year')->label('Year')->placeholder('-'),
                        TextEntry::make('kpi.period.quarter')->label('Quarter')->placeholder('-'),
                        TextEntry::make('kpi.status')->label('Status')->badge()->placeholder('-'),
                        TextEntry::make('kpi.total_nilai')->label('Total Nilai')->placeholder('-'),
                        TextEntry::make('kpi.predikat')->label('Predikat')->placeholder('-'),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kpi.employee.name')
                    ->label('Employee')
                    ->searchable(),
                TextColumn::make('kpi.period.year')
                    ->label('KPI Period')
                    ->sortable(),
                TextColumn::make('kpi.period.quarter')
                    ->label('Quarter')
                    ->sortable(),
                TextColumn::make('entity_type')
                    ->label('Entity Type')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(80)
                    ->searchable(),
            ])
            ->filters([
                Filter::make('period')
                    ->schema([
                        Select::make('kpi_period_id')
                            ->label('Period')
                            ->options(fn (): array => KpiPeriod::query()
                                ->orderByDesc('year')
                                ->orderBy('quarter')
                                ->get()
                                ->mapWithKeys(fn (KpiPeriod $period): array => [$period->id => "{$period->quarter} - {$period->year}"])
                                ->all()),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['kpi_period_id'] ?? null, fn (Builder $query, int | string $periodId): Builder => $query->whereHas('kpi', fn (Builder $query) => $query->where('kpi_period_id', $periodId)))),
                Filter::make('employee')
                    ->schema([
                        Select::make('employee_id')
                            ->label('Employee')
                            ->searchable()
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['employee_id'] ?? null, fn (Builder $query, int | string $employeeId): Builder => $query->whereHas('kpi', fn (Builder $query) => $query->where('employee_id', $employeeId)))),
                Filter::make('action')
                    ->schema([
                        Select::make('action')
                            ->label('Action')
                            ->searchable()
                            ->options(fn (): array => ActivityHistory::query()
                                ->distinct()
                                ->orderBy('action')
                                ->pluck('action', 'action')
                                ->all()),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['action'] ?? null, fn (Builder $query, string $action): Builder => $query->where('action', $action))),
                Filter::make('date_range')
                    ->schema([
                        DatePicker::make('from')->label('Tanggal Mulai'),
                        DatePicker::make('until')->label('Tanggal Akhir'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityHistories::route('/'),
            'view' => ViewActivityHistory::route('/{record}'),
        ];
    }

    private static function formatJson(mixed $state): string
    {
        if (blank($state)) {
            return '-';
        }

        if (is_string($state)) {
            $decoded = json_decode($state, true);
            $state = json_last_error() === JSON_ERROR_NONE ? $decoded : $state;
        }

        return json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '-';
    }
}
