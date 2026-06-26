<?php

namespace App\Filament\Resources\KpiPeriods;

use App\Filament\Resources\KpiPeriods\Pages\CreateKpiPeriod;
use App\Filament\Resources\KpiPeriods\Pages\EditKpiPeriod;
use App\Filament\Resources\KpiPeriods\Pages\ListKpiPeriods;
use App\Models\KpiPeriod;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KpiPeriodResource extends Resource
{
    protected static ?string $model = KpiPeriod::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Periode KPI';

    protected static ?string $pluralModelLabel = 'Periode KPI';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Periode KPI')
                ->schema([
                    TextInput::make('year')->label('Tahun')->numeric()->minValue(2000)->maxValue(2100)->required(),
                    Select::make('quarter')->label('Quarter')->options([
                        'Q1' => 'Q1',
                        'Q2' => 'Q2',
                        'Q3' => 'Q3',
                        'Q4' => 'Q4',
                    ])->required(),
                    DatePicker::make('start_date')->label('Start Date')->required(),
                    DatePicker::make('end_date')->label('End Date')->required(),
                    DatePicker::make('auto_submit_deadline')->label('Auto Submit Deadline')->required(),
                    Toggle::make('is_active')->label('Aktif')->default(false),
                    Toggle::make('is_closed')->label('Closed')->default(false),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year')->label('Tahun')->sortable()->searchable(),
                TextColumn::make('quarter')->label('Quarter')->badge()->sortable(),
                TextColumn::make('start_date')->label('Start')->date()->sortable(),
                TextColumn::make('end_date')->label('End')->date()->sortable(),
                TextColumn::make('auto_submit_deadline')->label('Auto Submit Deadline')->date()->sortable(),
                TextColumn::make('is_active')->label('Aktif')->badge()->sortable(),
                TextColumn::make('is_closed')->label('Closed')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('quarter')->options(['Q1' => 'Q1', 'Q2' => 'Q2', 'Q3' => 'Q3', 'Q4' => 'Q4']),
                SelectFilter::make('is_active')->label('Aktif')->options([1 => 'Aktif', 0 => 'Nonaktif']),
                SelectFilter::make('is_closed')->label('Closed')->options([1 => 'Closed', 0 => 'Open']),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKpiPeriods::route('/'),
            'create' => CreateKpiPeriod::route('/create'),
            'edit' => EditKpiPeriod::route('/{record}/edit'),
        ];
    }
}
