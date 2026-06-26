<?php

namespace App\Filament\Resources\MasterKonfigurasiKpis;

use App\Filament\Resources\MasterKonfigurasiKpis\Pages\CreateMasterKonfigurasiKpi;
use App\Filament\Resources\MasterKonfigurasiKpis\Pages\EditMasterKonfigurasiKpi;
use App\Filament\Resources\MasterKonfigurasiKpis\Pages\ListMasterKonfigurasiKpis;
use App\Models\MasterKonfigurasiKpi;
use App\Models\User;
use App\Services\Kpi\KpiRecalculationService;
use App\Support\NumberFormat;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MasterKonfigurasiKpiResource extends Resource
{
    protected static ?string $model = MasterKonfigurasiKpi::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Master Konfigurasi KPI';

    protected static ?string $pluralModelLabel = 'Master Konfigurasi KPI';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konfigurasi Umum KPI')
                ->schema([
                    Select::make('kode')
                        ->label('Jenis Konfigurasi')
                        ->options(self::kodeOptions())
                        ->searchable()
                        ->required(),
                    TextInput::make('nama')->label('Nama')->required()->maxLength(150),
                    TextInput::make('nilai')->label('Nilai')->numeric()->minValue(0)->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->required(),
                    Select::make('tipe_nilai')
                        ->label('Tipe Nilai')
                        ->options([
                            'number' => 'Number',
                            'percentage' => 'Percentage',
                        ])
                        ->default('number')
                        ->required(),
                    TextInput::make('version')->label('Version')->numeric()->minValue(1)->default(1)->required(),
                    Toggle::make('aktif')->label('Aktif')->default(true),
                    DatePicker::make('effective_from')->label('Effective From'),
                    DatePicker::make('effective_until')->label('Effective Until'),
                    Textarea::make('deskripsi')->label('Deskripsi')->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->sortable(),
                TextColumn::make('nilai')->label('Nilai')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('tipe_nilai')->label('Tipe')->badge()->sortable(),
                TextColumn::make('version')->label('Version')->sortable(),
                TextColumn::make('aktif')->label('Aktif')->badge()->sortable(),
                TextColumn::make('effective_from')->label('Effective From')->date()->placeholder('-')->sortable(),
                TextColumn::make('effective_until')->label('Effective Until')->date()->placeholder('-')->sortable(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('kode')->label('Jenis Konfigurasi')->options(self::kodeOptions()),
                SelectFilter::make('tipe_nilai')->options([
                    'number' => 'Number',
                    'percentage' => 'Percentage',
                ]),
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
            'index' => ListMasterKonfigurasiKpis::route('/'),
            'create' => CreateMasterKonfigurasiKpi::route('/create'),
            'edit' => EditMasterKonfigurasiKpi::route('/{record}/edit'),
        ];
    }

    /** @return array<string, string> */
    private static function kodeOptions(): array
    {
        return [
            'hari_kerja_tahunan' => 'Hari Kerja Tahunan',
            'bobot_final_kinerja_hasil' => 'Bobot Final Kinerja Hasil',
            'bobot_final_perilaku' => 'Bobot Final Perilaku',
            'persentase_kenaikan_grade' => 'Persentase Kenaikan Grade',
        ];
    }
}
