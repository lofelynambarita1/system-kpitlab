<?php

namespace App\Filament\Resources\MasterPredikatKinerjas;

use App\Filament\Resources\MasterPredikatKinerjas\Pages\CreateMasterPredikatKinerja;
use App\Filament\Resources\MasterPredikatKinerjas\Pages\EditMasterPredikatKinerja;
use App\Filament\Resources\MasterPredikatKinerjas\Pages\ListMasterPredikatKinerjas;
use App\Models\MasterPredikatKinerja;
use App\Models\User;
use App\Services\Kpi\KpiRecalculationService;
use App\Support\NumberFormat;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MasterPredikatKinerjaResource extends Resource
{
    protected static ?string $model = MasterPredikatKinerja::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-trophy';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Master Predikat Kinerja';

    protected static ?string $pluralModelLabel = 'Master Predikat Kinerja';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Predikat Kinerja')
                ->schema([
                    TextInput::make('nama_predikat')->label('Nama Predikat')->required()->maxLength(100),
                    TextInput::make('nilai_min')->label('Nilai Min')->numeric()->minValue(0)->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->required(),
                    TextInput::make('nilai_max')->label('Nilai Max')->numeric()->minValue(0)->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->required(),
                    Select::make('warna')
                        ->label('Warna')
                        ->options([
                            'gray' => 'Gray',
                            'danger' => 'Danger',
                            'warning' => 'Warning',
                            'success' => 'Success',
                            'info' => 'Info',
                            'primary' => 'Primary',
                        ])
                        ->default('gray')
                        ->required(),
                    TextInput::make('version')->label('Version')->numeric()->minValue(1)->default(1)->required(),
                    Toggle::make('aktif')->label('Aktif')->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_predikat')->label('Predikat')->searchable()->sortable(),
                TextColumn::make('nilai_min')->label('Nilai Min')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('nilai_max')->label('Nilai Max')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('warna')->label('Warna')->badge()->sortable(),
                TextColumn::make('version')->label('Version')->sortable(),
                TextColumn::make('aktif')->label('Aktif')->badge()->sortable(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('aktif')->options([1 => 'Aktif', 0 => 'Nonaktif']),
            ])
            ->headerActions([
                self::recalculateKpiAction(),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }

    private static function recalculateKpiAction(): Action
    {
        return Action::make('recalculate_kpi')
            ->label('Recalculate KPI')
            ->icon('heroicon-o-calculator')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Recalculate KPI')
            ->modalDescription('Hitung ulang KPI berstatus draft, need_revision, dan submitted memakai predikat terbaru. KPI approved tidak akan dihitung ulang.')
            ->action(function (KpiRecalculationService $recalculationService): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    Notification::make()
                        ->title('Recalculate KPI gagal')
                        ->body('Admin login tidak valid.')
                        ->danger()
                        ->send();

                    return;
                }

                $summary = $recalculationService->recalculateEditableKpis($actor);

                Notification::make()
                    ->title('Recalculate KPI selesai')
                    ->body("Total: {$summary['total']}. Berhasil: {$summary['success']}. Gagal/dilewati: {$summary['failed']}. KPI approved tidak dihitung ulang.")
                    ->color($summary['failed'] > 0 ? 'warning' : 'success')
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterPredikatKinerjas::route('/'),
            'create' => CreateMasterPredikatKinerja::route('/create'),
            'edit' => EditMasterPredikatKinerja::route('/{record}/edit'),
        ];
    }
}
