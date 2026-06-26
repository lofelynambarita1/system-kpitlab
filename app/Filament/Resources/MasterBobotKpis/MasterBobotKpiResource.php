<?php

namespace App\Filament\Resources\MasterBobotKpis;

use App\Filament\Resources\MasterBobotKpis\Pages\CreateMasterBobotKpi;
use App\Filament\Resources\MasterBobotKpis\Pages\EditMasterBobotKpi;
use App\Filament\Resources\MasterBobotKpis\Pages\ListMasterBobotKpis;
use App\Models\MasterBobotKpi;
use App\Models\User;
use App\Services\Kpi\KpiRecalculationService;
use App\Support\NumberFormat;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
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

class MasterBobotKpiResource extends Resource
{
    protected static ?string $model = MasterBobotKpi::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Master Bobot KPI';

    protected static ?string $pluralModelLabel = 'Master Bobot KPI';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konfigurasi Bobot KPI')
                ->schema([
                    Select::make('kode')
                        ->label('Kategori Bobot')
                        ->options(self::kodeOptions())
                        ->required(),
                    TextInput::make('nama')->label('Nama')->required()->maxLength(100),
                    TextInput::make('persentase')->label('Persentase')->numeric()->minValue(0)->maxValue(100)->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->required()->suffix('%'),
                    TextInput::make('version')->label('Version')->numeric()->minValue(1)->default(1)->required(),
                    DatePicker::make('effective_from')->label('Effective From'),
                    DatePicker::make('effective_until')->label('Effective Until'),
                    Toggle::make('aktif')->label('Aktif')->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('persentase')->label('Persentase')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->suffix('%')->sortable(),
                TextColumn::make('version')->label('Version')->sortable(),
                TextColumn::make('aktif')->label('Aktif')->badge()->sortable(),
                TextColumn::make('effective_from')->label('Effective From')->date()->placeholder('-')->sortable(),
                TextColumn::make('effective_until')->label('Effective Until')->date()->placeholder('-')->sortable(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('kode')->label('Kategori Bobot')->options(self::kodeOptions()),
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
            ->modalDescription('Hitung ulang KPI berstatus draft, need_revision, dan submitted memakai data master terbaru. KPI approved tidak akan dihitung ulang.')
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
            'index' => ListMasterBobotKpis::route('/'),
            'create' => CreateMasterBobotKpi::route('/create'),
            'edit' => EditMasterBobotKpi::route('/{record}/edit'),
        ];
    }

    /** @return array<string, string> */
    private static function kodeOptions(): array
    {
        return [
            'jobdesc' => 'Jobdesc',
            'sd' => 'Self Development',
            'hra' => 'HR Activity',
            'ci' => 'Continuous Improvement',
        ];
    }
}
