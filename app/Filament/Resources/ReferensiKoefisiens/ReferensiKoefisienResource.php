<?php

namespace App\Filament\Resources\ReferensiKoefisiens;

use App\Filament\Resources\ReferensiKoefisiens\Pages\CreateReferensiKoefisien;
use App\Filament\Resources\ReferensiKoefisiens\Pages\EditReferensiKoefisien;
use App\Filament\Resources\ReferensiKoefisiens\Pages\ListReferensiKoefisiens;
use App\Models\ReferensiKoefisien;
use App\Models\Role;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReferensiKoefisienResource extends Resource
{
    protected static ?string $model = ReferensiKoefisien::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-table-cells';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Referensi Koefisien';

    protected static ?string $pluralModelLabel = 'Referensi Koefisien';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Referensi Koefisien KPI')
                ->schema([
                    Select::make('kategori')
                        ->label('Kategori')
                        ->options(self::kategoriOptions())
                        ->required()
                        ->live(),
                    Select::make('role_id')
                        ->label('Role')
                        ->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->required(fn (Get $get): bool => $get('kategori') === 'koefisien_role')
                        ->visible(fn (Get $get): bool => $get('kategori') === 'koefisien_role')
                        ->dehydrateStateUsing(fn (?int $state, Get $get): ?int => $get('kategori') === 'koefisien_role' ? $state : null)
                        ->dehydrated()
                        ->nullable(),
                    TextInput::make('pilihan')
                        ->label('Nama / Pilihan')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('nilai_koefisien')
                        ->label('Nilai Koefisien')
                        ->numeric()
                        ->minValue(0)
                        ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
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
                TextColumn::make('kategori')->label('Kategori')->badge()->formatStateUsing(fn (string $state): string => self::kategoriOptions()[$state] ?? $state)->searchable()->sortable(),
                TextColumn::make('role.name')->label('Role')->placeholder('-')->searchable()->sortable(),
                TextColumn::make('pilihan')->label('Nama / Pilihan')->searchable()->sortable(),
                TextColumn::make('nilai_koefisien')->label('Nilai Koefisien')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('version')->label('Version')->sortable(),
                TextColumn::make('aktif')->label('Aktif')->badge()->sortable(),
                TextColumn::make('effective_from')->label('Effective From')->date()->placeholder('-')->sortable(),
                TextColumn::make('effective_until')->label('Effective Until')->date()->placeholder('-')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(self::kategoriOptions()),
                SelectFilter::make('aktif')->options([1 => 'Aktif', 0 => 'Nonaktif']),
                SelectFilter::make('role_id')->label('Role')->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'id')->all()),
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
            'index' => ListReferensiKoefisiens::route('/'),
            'create' => CreateReferensiKoefisien::route('/create'),
            'edit' => EditReferensiKoefisien::route('/{record}/edit'),
        ];
    }

    /** @return array<string, string> */
    private static function kategoriOptions(): array
    {
        return [
            'koefisien_role' => 'Koefisien Role / Grade',
            'on_time_budget' => 'On Time Budget',
            'grade_project' => 'Grade Project',
            'sd' => 'Jenis Kegiatan - Self Development',
            'hra' => 'Jenis Kegiatan - HR Activity',
            'ci' => 'Jenis Kegiatan - Continuous Improvement',
        ];
    }
}
