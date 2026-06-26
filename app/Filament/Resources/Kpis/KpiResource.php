<?php

namespace App\Filament\Resources\Kpis;

use App\Filament\Resources\Kpis\Pages\CreateKpi;
use App\Filament\Resources\Kpis\Pages\EditKpi;
use App\Filament\Resources\Kpis\Pages\ListKpis;
use App\Filament\Resources\Kpis\Pages\ViewKpi;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\MasterPerilaku;
use App\Models\MasterPerilakuTemplateItem;
use App\Models\ReferensiKoefisien;
use App\Models\User;
use App\Services\Kpi\KpiApprovalService;
use App\Services\Kpi\KpiCalculationService;
use App\Services\Kpi\PerilakuTemplateService;
use App\Support\NumberFormat;
use Filament\Actions\Action;
use Illuminate\Validation\Rule;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class KpiResource extends Resource
{
    protected static ?string $model = Kpi::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string | \UnitEnum | null $navigationGroup = 'KPI';

    protected static ?string $modelLabel = 'KPI';

    protected static ?string $pluralModelLabel = 'KPI';

    protected static ?string $recordTitleAttribute = 'id';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('viewAny', Kpi::class);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query->with(['employee', 'period', 'currentApprover']);
        }

        return $query->where('employee_id', $user->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Header KPI')
                    ->schema([
                        Select::make('employee_id')
                            ->label('Employee')
                            ->options(fn (): array => auth()->user() ? [auth()->id() => auth()->user()->name] : [])
                            ->default(fn (): ?int => auth()->id())
                            ->disabled()
                            ->dehydrated(false)
                            ->required(),
                        Select::make('kpi_period_id')
                            ->label('Periode KPI')
                            ->options(fn (): array => KpiPeriod::query()
                                ->orderByDesc('year')
                                ->orderBy('quarter')
                                ->get()
                                ->mapWithKeys(fn (KpiPeriod $period): array => [$period->id => "{$period->quarter} - {$period->year}"])
                                ->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get): null {
                                self::fillTargetPreview($set, $get);
                                self::fillPerilakuRows($set, (int) ($get('kpi_period_id') ?: 0));

                                return null;
                            })
                            ->rules(fn (?Kpi $record): array => [
                                Rule::unique(Kpi::class, 'kpi_period_id')
                                    ->where('employee_id', auth()->id())
                                    ->ignore($record?->id),
                            ])
                            ->required()
                            ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'submitted' => 'Submitted',
                                'need_revision' => 'Need Revision',
                                'approved' => 'Approved',
                            ])
                            ->default('draft')
                            ->disabled()
                            ->dehydrated(false)
                            ->required(),
                        Select::make('current_approver_id')
                            ->label('Current Approver')
                            ->relationship('currentApprover', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled()
                            ->dehydrated(false)
                            ->nullable(),
                    ])
                    ->columns(2),

                Section::make('Total Cuti')
                    ->schema([
                        TextInput::make('total_cuti')
                            ->label('Total Cuti')
                            ->numeric()
                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get): null {
                                self::fillTargetPreview($set, $get);
                                self::fillLiveScore($set, $get);

                                return null;
                            })
                            ->required()
                            ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                        TextInput::make('hari_kerja_efektif')
                            ->label('Hari Kerja Efektif')
                            ->numeric()
                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                            ->readOnly()
                            ->dehydrated()
                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft'),
                        TextInput::make('target_point_minimal')
                            ->label('Target Point Minimal')
                            ->numeric()
                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                            ->readOnly()
                            ->dehydrated()
                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft'),
                    ])
                    ->columns(3),

                Section::make('KPI Hasil')
                    ->columnSpanFull()
                    ->columns(1)
                    ->schema([
                        Section::make('Jobdesc')
                            ->collapsible()
                            ->collapsed(true)
                            ->schema([
                                Repeater::make('hasil_jobdesc')
                                    ->label('Jobdesc')
                                    ->relationship('hasil', fn ($query) => $query->where('jenis_subform', 'jobdesc'))
                                    ->schema([
                                        Hidden::make('jenis_subform')->default('jobdesc'),
                                        Select::make('on_time_budget_ref_id')
                                            ->label('On Time/Budget Ref')
                                            ->options(fn (): array => self::koefisienOptions('on_time_budget'))
                                            ->searchable()
                                            ->nullable(),
                                        Select::make('grade_project_ref_id')
                                            ->label('Grade Project Ref')
                                            ->options(fn (): array => self::koefisienOptions('grade_project'))
                                            ->searchable()
                                            ->nullable(),
                                        Hidden::make('jenis_kegiatan'),
                                        Textarea::make('kegiatan')
                                            ->label('Kegiatan/Bukti')
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->columnSpanFull(),
                                        Textarea::make('indikator')
                                            ->label('Indikator')
                                            ->columnSpanFull(),
                                        Hidden::make('koefisien')
                                            ->dehydrated(false),
                                        Hidden::make('jumlah_koefisien')
                                            ->dehydrated(false),
                                        TextInput::make('mandays')
                                            ->label('Mandays')
                                            ->numeric()
                                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                                            ->minValue(1)
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->afterStateUpdated(fn (Set $set, Get $get): null => self::fillLiveScore($set, $get)),
                                        Hidden::make('total_mandays_penugasan')
                                            ->dehydrated(false),
                                        Hidden::make('point')
                                            ->dehydrated(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Tambah Baris')
                                    ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                            ]),

                        Section::make('Continuous Improvement')
                            ->collapsible()
                            ->collapsed(true)
                            ->schema([
                                Repeater::make('hasil_ci')
                                    ->label('Continuous Improvement')
                                    ->relationship('hasil', fn ($query) => $query->where('jenis_subform', 'ci'))
                                    ->schema([
                                        Hidden::make('jenis_subform')->default('ci'),
                                        Select::make('jenis_kegiatan_ref_id')
                                            ->label('Jenis Kegiatan Ref')
                                            ->options(fn (Get $get): array => self::jenisKegiatanOptions($get('jenis_subform')))
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set, mixed $state): null => self::fillReferenceSnapshot($set, $state))
                                            ->nullable(),
                                        Hidden::make('jenis_kegiatan'),
                                        Textarea::make('kegiatan')
                                            ->label('Kegiatan/Bukti')
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->columnSpanFull(),
                                        Textarea::make('indikator')
                                            ->label('Indikator')
                                            ->columnSpanFull(),
                                        Hidden::make('koefisien')
                                            ->dehydrated(false),
                                        Hidden::make('jumlah_koefisien')
                                            ->dehydrated(false),
                                        TextInput::make('mandays')
                                            ->label('Mandays')
                                            ->numeric()
                                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                                            ->minValue(1)
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->afterStateUpdated(fn (Set $set, Get $get): null => self::fillLiveScore($set, $get)),
                                        Hidden::make('total_mandays_penugasan')
                                            ->dehydrated(false),
                                        Hidden::make('point')
                                            ->dehydrated(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Tambah Baris')
                                    ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                            ]),

                        Section::make('Self Development')
                            ->collapsible()
                            ->collapsed(true)
                            ->schema([
                                Repeater::make('hasil_sd')
                                    ->label('Self Development')
                                    ->relationship('hasil', fn ($query) => $query->where('jenis_subform', 'sd'))
                                    ->schema([
                                        Hidden::make('jenis_subform')->default('sd'),
                                        Select::make('jenis_kegiatan_ref_id')
                                            ->label('Jenis Kegiatan Ref')
                                            ->options(fn (Get $get): array => self::jenisKegiatanOptions($get('jenis_subform')))
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set, mixed $state): null => self::fillReferenceSnapshot($set, $state))
                                            ->nullable(),
                                        Hidden::make('jenis_kegiatan'),
                                        Textarea::make('kegiatan')
                                            ->label('Kegiatan/Bukti')
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->columnSpanFull(),
                                        Textarea::make('indikator')
                                            ->label('Indikator')
                                            ->columnSpanFull(),
                                        Hidden::make('koefisien')
                                            ->dehydrated(false),
                                        Hidden::make('jumlah_koefisien')
                                            ->dehydrated(false),
                                        TextInput::make('mandays')
                                            ->label('Mandays')
                                            ->numeric()
                                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                                            ->minValue(1)
                                            ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                            ->afterStateUpdated(fn (Set $set, Get $get): null => self::fillLiveScore($set, $get)),
                                        Hidden::make('total_mandays_penugasan')
                                            ->dehydrated(false),
                                        Hidden::make('point')
                                            ->dehydrated(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Tambah Baris')
                                    ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                            ]),

                        Section::make('HR Activity')
                            ->collapsible()
                            ->collapsed(true)
                            ->schema([
                                Repeater::make('hasil_hra')
                                    ->label('HR Activity')
                                    ->relationship('hasil', fn ($query) => $query->where('jenis_subform', 'hra'))
                                    ->schema([
                                        Hidden::make('jenis_subform')->default('hra'),
                                        Select::make('jenis_kegiatan_ref_id')
                                            ->label('Jenis Kegiatan Ref')
                                            ->options(fn (Get $get): array => self::jenisKegiatanOptions($get('jenis_subform')))
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set, mixed $state): null => self::fillReferenceSnapshot($set, $state))
                                            ->nullable(),
                                        Hidden::make('jenis_kegiatan'),
                                        Textarea::make('kegiatan')
                                            ->label('Kegiatan/Bukti')
                                            ->required()
                                            ->columnSpanFull(),
                                        Textarea::make('indikator')
                                            ->label('Indikator')
                                            ->columnSpanFull(),
                                        Hidden::make('koefisien')
                                            ->dehydrated(false),
                                        Hidden::make('jumlah_koefisien')
                                            ->dehydrated(false),
                                        TextInput::make('mandays')
                                            ->label('Mandays')
                                            ->numeric()
                                            ->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))
                                            ->minValue(1)
                                            ->required(),
                                        Hidden::make('total_mandays_penugasan')
                                            ->dehydrated(false),
                                        Hidden::make('point')
                                            ->dehydrated(false),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Tambah Baris')
                                    ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                            ]),
                    ]),

                Section::make('KPI Perilaku')
                    ->columnSpanFull()
                    ->description('Aspek perilaku diambil dinamis dari template role employee pada periode KPI.')
                    ->schema([
                        Repeater::make('perilaku')
                            ->label('Aspek Perilaku')
                            ->relationship('perilaku')
                            ->collapsible()
                            ->collapsed(true)
                            ->schema([
                                Hidden::make('master_perilaku_id'),
                                Select::make('template_item_id')
                                    ->label('Aspek Perilaku')
                                    ->options(fn (Get $get): array => self::perilakuTemplateOptions((int) ($get('../../kpi_period_id') ?: 0)))
                                    ->searchable()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->distinct()
                                    ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft'),
                                Select::make('score')
                                    ->label('Score')
                                    ->options(fn (): array => self::perilakuScoreOptions())
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set, Get $get, mixed $state): null => self::fillPerilakuDescription($set, $get('template_item_id'), $state))
                                    ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                    ->afterStateUpdated(fn (Set $set, Get $get): null => self::fillLiveScore($set, $get)),
                                Textarea::make('deskripsi')
                                    ->label('Deskripsi')
                                    ->required(fn (Get $get): bool => ($get('status') ?? 'draft') !== 'draft')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->maxItems(fn (Get $get): int => max(1, count(self::perilakuTemplateOptions((int) ($get('kpi_period_id') ?: 0)))))
                            ->addActionLabel('Tambah Aspek Perilaku')
                            ->disabled(fn (?Kpi $record): bool => self::isReadOnly($record)),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail KPI')
                    ->schema([
                        TextEntry::make('employee.name')->label('Employee'),
                        TextEntry::make('period.quarter')->label('Quarter'),
                        TextEntry::make('period.year')->label('Tahun'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('currentApprover.name')->label('Current Approver')->placeholder('-'),
                        TextEntry::make('total_cuti')->label('Total Cuti')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state)),
                        TextEntry::make('hari_kerja_efektif')->label('Hari Kerja Efektif')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state)),
                        TextEntry::make('target_point_minimal')->label('Target Point Minimal')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state)),
                        TextEntry::make('total_nilai')->label('Total Nilai')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->placeholder('-'),
                        TextEntry::make('predikat')->label('Predikat')->placeholder('-'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period.year')->label('Tahun')->sortable(),
                TextColumn::make('period.quarter')->label('Quarter')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'warning',
                        'need_revision' => 'danger',
                        'approved' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('currentApprover.name')->label('Current Approver')->placeholder('-'),
                TextColumn::make('total_cuti')->label('Total Cuti')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('target_point_minimal')->label('Target Point')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->sortable(),
                TextColumn::make('total_nilai')->label('Total Nilai')->formatStateUsing(fn (mixed $state): string => NumberFormat::clean($state))->placeholder('-')->sortable(),
                TextColumn::make('predikat')->label('Predikat')->placeholder('-'),
                TextColumn::make('updated_at')->label('Diubah')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'need_revision' => 'Need Revision',
                        'approved' => 'Approved',
                    ]),
                SelectFilter::make('kpi_period_id')
                    ->label('Periode')
                    ->options(fn (): array => KpiPeriod::query()
                        ->orderByDesc('year')
                        ->orderBy('quarter')
                        ->get()
                        ->mapWithKeys(fn (KpiPeriod $period): array => [$period->id => "{$period->quarter} - {$period->year}"])
                        ->all()),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Kpi $record): bool => ! (auth()->user()?->isAdmin() ?? false) && in_array($record->status, ['draft', 'need_revision'], true)),
                Action::make('submit_kpi')
                    ->label('Submit KPI')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Kpi $record): bool => auth()->user()?->can('submit', $record) ?? false)
                    ->action(function (Kpi $record, KpiApprovalService $approvalService): mixed {
                        try {
                            $kpi = $approvalService->submit($record, auth()->user());

                            Notification::make()
                                ->title('KPI berhasil disubmit')
                                ->body('KPI telah dikirim ke approver berikutnya.')
                                ->success()
                                ->send();

                            return redirect(static::getUrl('view', ['record' => $kpi]));
                        } catch (Throwable $exception) {
                            Notification::make()
                                ->title('Submit KPI gagal')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return null;
                        }
                    }),
                Action::make('admin_override_approve')
                    ->label('Admin Override Approve')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('alasan')->label('Alasan Override')->required(),
                    ])
                    ->visible(fn (Kpi $record): bool => (auth()->user()?->isAdmin() ?? false) && $record->status === 'submitted')
                    ->action(function (Kpi $record, array $data, KpiApprovalService $approvalService): mixed {
                        try {
                            $kpi = $approvalService->adminOverrideApprove($record, auth()->user(), (string) $data['alasan']);
                            Notification::make()->title('Admin override approve berhasil')->success()->send();

                            return redirect(static::getUrl('view', ['record' => $kpi]));
                        } catch (Throwable $exception) {
                            Notification::make()->title('Admin override approve gagal')->body($exception->getMessage())->danger()->send();

                            return null;
                        }
                    }),
                Action::make('admin_override_reject')
                    ->label('Admin Override Reject')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('alasan')->label('Alasan Override')->required(),
                    ])
                    ->visible(fn (Kpi $record): bool => (auth()->user()?->isAdmin() ?? false) && $record->status === 'submitted')
                    ->action(function (Kpi $record, array $data, KpiApprovalService $approvalService): mixed {
                        try {
                            $kpi = $approvalService->adminOverrideReject($record, auth()->user(), (string) $data['alasan']);
                            Notification::make()->title('Admin override reject berhasil')->success()->send();

                            return redirect(static::getUrl('view', ['record' => $kpi]));
                        } catch (Throwable $exception) {
                            Notification::make()->title('Admin override reject gagal')->body($exception->getMessage())->danger()->send();

                            return null;
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKpis::route('/'),
            'create' => CreateKpi::route('/create'),
            'view' => ViewKpi::route('/{record}'),
            'edit' => EditKpi::route('/{record}/edit'),
        ];
    }

    private static function isReadOnly(?Kpi $record): bool
    {
        return $record instanceof Kpi && in_array($record->status, ['submitted', 'approved'], true);
    }

    public static function targetDataForForm(?int $periodId, mixed $totalCuti): array
    {
        if (! auth()->id() || ! $periodId) {
            return [
                'hari_kerja_efektif' => 0,
                'target_point_minimal' => 0,
            ];
        }

        $kpi = new Kpi([
            'employee_id' => auth()->id(),
            'kpi_period_id' => $periodId,
            'total_cuti' => (int) ($totalCuti ?? 0),
        ]);

        $calculation = app(KpiCalculationService::class);
        $cuti = $calculation->calculateCuti($kpi);
        $targetPoints = $calculation->calculateTargetPoints($kpi);

        return [
            'hari_kerja_efektif' => $cuti['hari_kerja_efektif'],
            'target_point_minimal' => $targetPoints['target_point_minimal'],
        ];
    }

    public static function sanitizePerilakuRows(array $rows): array
    {
        return array_values(array_filter($rows, static function (mixed $row): bool {
            return is_array($row)
                && ! empty($row['template_item_id'])
                && $row['score'] !== null
                && $row['score'] !== '';
        }));
    }

    private static function fillTargetPreview(Set $set, Get $get): null
    {
        try {
            $targetData = self::targetDataForForm(
                $get('kpi_period_id') !== null ? (int) $get('kpi_period_id') : null,
                $get('total_cuti')
            );

            $set('hari_kerja_efektif', NumberFormat::clean($targetData['hari_kerja_efektif']));
            $set('target_point_minimal', NumberFormat::clean($targetData['target_point_minimal']));
        } catch (Throwable) {
            $set('hari_kerja_efektif', 0);
            $set('target_point_minimal', 0);
        }

        return null;
    }

    private static function fillPerilakuRows(Set $set, int $periodId = 0): null
    {
        $rows = collect(self::perilakuTemplateOptions($periodId))
            ->keys()
            ->map(fn ($id): array => ['template_item_id' => (int) $id, 'master_perilaku_id' => null, 'score' => null, 'deskripsi' => null])
            ->values()
            ->all();

        if ($rows !== []) {
            $set('perilaku', $rows);
        }

        return null;
    }

    private static function perilakuTemplateOptions(int $periodId = 0): array
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isAdmin()) {
            return [];
        }

        $effectiveDate = now()->toDateString();
        if ($periodId > 0) {
            $period = KpiPeriod::query()->find($periodId);
            $effectiveDate = $period?->end_date?->toDateString() ?? $effectiveDate;
        }

        try {
            return app(PerilakuTemplateService::class)
                ->activeItemsForUser($user, $effectiveDate)
                ->mapWithKeys(fn (MasterPerilakuTemplateItem $item): array => [$item->id => $item->urutan . '. ' . $item->aspek_perilaku . ' (min ' . $item->minimum_capaian_indikator . ')'])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    private static function fillPerilakuDescription(Set $set, mixed $templateItemId, mixed $score): null
    {
        $item = $templateItemId ? MasterPerilakuTemplateItem::query()->find($templateItemId) : null;
        $score = (int) $score;

        if ($item instanceof MasterPerilakuTemplateItem && $score >= 1 && $score <= 5) {
            $set('deskripsi', $item->indicatorForScore($score));
        }

        return null;
    }

    private static function fillLiveScore(Set $set, Get $get): null
    {
        try {
            $kpi = new Kpi([
                'employee_id' => auth()->id(),
                'kpi_period_id' => $get('kpi_period_id') ? (int) $get('kpi_period_id') : null,
                'total_cuti' => (int) ($get('total_cuti') ?? 0),
            ]);

            $service = app(KpiCalculationService::class);

            try {
                $targetPoints = $service->calculateTargetPoints($kpi);
                $targetMinimal = (float) $targetPoints['target_point_minimal'];
            } catch (\Throwable) {
                $targetMinimal = 0.0;
            }

            $totalPointHasil = 0.0;

            $jobdescRows = $get('hasil_jobdesc') ?? [];
            foreach ($jobdescRows as $row) {
                $mandays = (float) ($row['mandays'] ?? 0);
                $onId = $row['on_time_budget_ref_id'] ?? null;
                $gradeId = $row['grade_project_ref_id'] ?? null;

                if ($mandays > 0 && $onId && $gradeId) {
                    $onRef = ReferensiKoefisien::query()->find($onId);
                    $gradeRef = ReferensiKoefisien::query()->find($gradeId);

                    if ($onRef instanceof ReferensiKoefisien && $gradeRef instanceof ReferensiKoefisien) {
                        $jumlah = (float) $onRef->nilai_koefisien + (float) $gradeRef->nilai_koefisien;
                        $pt = ($mandays * $jumlah) / 2;
                        $totalPointHasil += $pt;
                    }
                }
            }

            foreach (['hasil_ci', 'hasil_sd', 'hasil_hra'] as $key) {
                $rows = $get($key) ?? [];
                foreach ($rows as $row) {
                    $mandays = (float) ($row['mandays'] ?? 0);
                    $refId = $row['jenis_kegiatan_ref_id'] ?? null;

                    if ($mandays > 0 && $refId) {
                        $ref = ReferensiKoefisien::query()->find($refId);
                        if ($ref instanceof ReferensiKoefisien) {
                            $totalPointHasil += ((float) $ref->nilai_koefisien) * $mandays;
                        }
                    }
                }
            }

            $perilakuRows = $get('perilaku') ?? [];
            $ratios = [];
            foreach ($perilakuRows as $p) {
                if (! empty($p['template_item_id']) && isset($p['score'])) {
                    $item = MasterPerilakuTemplateItem::query()->find($p['template_item_id']);
                    $score = (int) $p['score'];
                    if ($item instanceof MasterPerilakuTemplateItem && $item->minimum_capaian_indikator > 0 && $score >= 1) {
                        $ratios[] = $score / (int) $item->minimum_capaian_indikator;
                    }
                }
            }

            $avgPerilaku = count($ratios) ? array_sum($ratios) / count($ratios) : 0.0;

            $bobotFinalKinerja = (float) (MasterKonfigurasiKpi::query()->where('kode', 'bobot_final_kinerja_hasil')->where('aktif', true)->orderByDesc('version')->value('nilai') ?? 0) / 100;
            $bobotFinalPerilaku = (float) (MasterKonfigurasiKpi::query()->where('kode', 'bobot_final_perilaku')->where('aktif', true)->orderByDesc('version')->value('nilai') ?? 0) / 100;

            $nilaiKinerjaHasil = $targetMinimal > 0 ? $totalPointHasil / $targetMinimal : 0.0;
            $finalScoreKinerjaHasil = $bobotFinalKinerja * 5 * $nilaiKinerjaHasil;
            $finalScorePerilaku = $bobotFinalPerilaku * $avgPerilaku;
            $finalScoreKpi = $finalScoreKinerjaHasil + $finalScorePerilaku;

            $predikat = MasterPredikatKinerja::query()
                ->where('aktif', true)
                ->where('nilai_min', '<=', $finalScoreKpi)
                ->where('nilai_max', '>=', $finalScoreKpi)
                ->orderByDesc('version')
                ->orderByDesc('nilai_min')
                ->value('nama_predikat');

            $set('preview_total_point_hasil', NumberFormat::clean($totalPointHasil));
            $set('preview_total_nilai', NumberFormat::clean($finalScoreKpi));
            $set('preview_predikat', $predikat ?? '-');
        } catch (\Throwable) {
            $set('preview_total_point_hasil', 0);
            $set('preview_total_nilai', 0);
            $set('preview_predikat', '-');
        }

        return null;
    }

    private static function perilakuScoreOptions(): array
    {
        $maxScore = app(KpiCalculationService::class)->maxPerilakuScore();

        return collect(range(1, $maxScore))
            ->mapWithKeys(fn (int $score): array => [$score => (string) $score])
            ->all();
    }

    private static function fillReferenceSnapshot(Set $set, mixed $referenceId): null
    {
        $reference = $referenceId ? ReferensiKoefisien::query()->find($referenceId) : null;

        if (! $reference instanceof ReferensiKoefisien) {
            $set('jenis_kegiatan', null);
            $set('koefisien', null);

            return null;
        }

        $set('jenis_kegiatan', $reference->pilihan);
        $set('koefisien', NumberFormat::clean($reference->nilai_koefisien));

        return null;
    }

    private static function koefisienOptions(string $kategori): array
    {
        $today = now()->toDateString();

        return ReferensiKoefisien::query()
            ->where('kategori', $kategori)
            ->whereNull('role_id')
            ->where('aktif', true)
            ->where(function (Builder $query) use ($today) {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $today);
            })
            ->where(function (Builder $query) use ($today) {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $today);
            })
            ->orderBy('pilihan')
            ->orderByDesc('version')
            ->get()
            ->unique('pilihan')
            ->mapWithKeys(fn (ReferensiKoefisien $ref): array => [$ref->id => $ref->pilihan . ' (' . NumberFormat::clean($ref->nilai_koefisien) . ')'])
            ->all();
    }

    private static function jenisKegiatanOptions(?string $jenisSubform): array
    {
        return match ($jenisSubform) {
            'ci' => self::koefisienOptions('ci'),
            'sd' => self::koefisienOptions('sd'),
            'hra' => self::koefisienOptions('hra'),
            default => [],
        };
    }
}
