<?php

namespace App\Filament\Resources\ReviewKpis;

use App\Filament\Resources\ReviewKpis\Pages\ListReviewKpis;
use App\Filament\Resources\ReviewKpis\Pages\ViewReviewKpi;
use App\Models\Kpi;
use App\Models\User;
use App\Services\Kpi\KpiApprovalService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

class ReviewKpiResource extends Resource
{
    protected static ?string $model = Kpi::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    protected static string | \UnitEnum | null $navigationGroup = 'Review KPI';

    protected static ?string $modelLabel = 'Review KPI';

    protected static ?string $pluralModelLabel = 'Review KPI';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->status_akun === 'aktif'
            && ! $user->isAdmin()
            && $user->hasAnyRoleCode(['ROLE_LEAD', 'ROLE_LEAD_HR', 'ROLE_MANAGER']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['employee', 'period', 'currentApprover', 'hasil', 'perilaku.masterPerilaku', 'perilaku.templateItem', 'reviews.reviewer'])
            ->where('status', 'submitted');

        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('current_approver_id', $user->id);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Header KPI')
                    ->schema([
                        TextEntry::make('employee.name')->label('Employee'),
                        TextEntry::make('period.year')->label('Tahun'),
                        TextEntry::make('period.quarter')->label('Quarter'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('currentApprover.name')->label('Current Approver')->placeholder('-'),
                        TextEntry::make('total_cuti')->label('Total Cuti'),
                        TextEntry::make('hari_kerja_efektif')->label('Hari Kerja Efektif'),
                        TextEntry::make('target_point_minimal')->label('Target Point Minimal'),
                        TextEntry::make('total_nilai')->label('Total Nilai')->placeholder('-'),
                        TextEntry::make('predikat')->label('Predikat')->placeholder('-'),
                        TextEntry::make('submitted_at')->label('Submitted At')->dateTime()->placeholder('-'),
                    ])
                    ->columns(3),

                Section::make('KPI Hasil')
                    ->schema([
                        RepeatableEntry::make('hasil')
                            ->label('KPI Hasil')
                            ->schema([
                                TextEntry::make('jenis_subform')->label('Subform')->badge(),
                                TextEntry::make('jenis_kegiatan')->label('Jenis Kegiatan')->placeholder('-'),
                                TextEntry::make('kegiatan')->label('Kegiatan/Bukti')->columnSpanFull(),
                                TextEntry::make('indikator')->label('Indikator')->placeholder('-')->columnSpanFull(),
                                TextEntry::make('koefisien')->label('Koefisien')->placeholder('-'),
                                TextEntry::make('jumlah_koefisien')->label('Jumlah Koefisien')->placeholder('-'),
                                TextEntry::make('mandays')->label('Mandays'),
                                TextEntry::make('total_mandays_penugasan')->label('Total Mandays')->placeholder('-'),
                                TextEntry::make('point')->label('Point')->placeholder('-'),
                            ])
                            ->columns(3),
                    ]),

                Section::make('KPI Perilaku')
                    ->schema([
                        RepeatableEntry::make('perilaku')
                            ->label('KPI Perilaku')
                            ->schema([
                                TextEntry::make('templateItem.aspek_perilaku')->label('Aspek')->placeholder(fn ($record): string => $record->masterPerilaku?->aspek_perilaku ?? '-'),
                                TextEntry::make('score')->label('Score')->badge(),
                                TextEntry::make('deskripsi')->label('Deskripsi')->columnSpanFull(),
                            ])
                            ->columns(2),
                    ]),

                Section::make('Review History')
                    ->schema([
                        RepeatableEntry::make('reviews')
                            ->label('Review History')
                            ->schema([
                                TextEntry::make('reviewer.name')->label('Reviewer'),
                                TextEntry::make('review_level')->label('Level')->badge(),
                                TextEntry::make('keputusan')->label('Keputusan')->badge(),
                                TextEntry::make('komentar')->label('Komentar')->placeholder('-')->columnSpanFull(),
                                TextEntry::make('review_date')->label('Review Date')->dateTime(),
                            ])
                            ->columns(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')->label('Employee')->searchable()->sortable(),
                TextColumn::make('period.year')->label('Period')->sortable(),
                TextColumn::make('period.quarter')->label('Quarter')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
                TextColumn::make('currentApprover.name')->label('Current Approver')->placeholder('-'),
                TextColumn::make('total_nilai')->label('Total Nilai')->placeholder('-')->sortable(),
                TextColumn::make('predikat')->label('Predikat')->placeholder('-'),
                TextColumn::make('submitted_at')->label('Submitted At')->dateTime()->sortable(),
            ])
            ->actions([
                ViewAction::make(),
                self::approveAction(),
                self::rejectAction(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    self::bulkApproveAction(),
                    self::bulkRejectAction(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviewKpis::route('/'),
            'view' => ViewReviewKpi::route('/{record}'),
        ];
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon('heroicon-o-check')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Kpi $record): bool => self::canReviewRecord($record))
            ->action(function (Kpi $record): mixed {
                $user = auth()->user();

                if (! $user instanceof User) {
                    self::notifyError('Approve KPI gagal', 'User tidak terautentikasi.');

                    return null;
                }

                try {
                    app(KpiApprovalService::class)->approve($record, $user);
                    Notification::make()
                        ->title('KPI berhasil disetujui')
                        ->body('KPI telah diproses ke tahap berikutnya.')
                        ->success()
                        ->send();

                    return redirect(self::getUrl('index'));
                } catch (Throwable $exception) {
                    self::notifyError('Approve KPI gagal', $exception->getMessage());

                    return null;
                }
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->requiresConfirmation()
            ->schema([
                Textarea::make('komentar')
                    ->label('Komentar Reject')
                    ->required(),
            ])
            ->visible(fn (Kpi $record): bool => self::canReviewRecord($record))
            ->action(function (Kpi $record, array $data): mixed {
                $user = auth()->user();

                if (! $user instanceof User) {
                    self::notifyError('Reject KPI gagal', 'User tidak terautentikasi.');

                    return null;
                }

                try {
                    app(KpiApprovalService::class)->reject($record, $user, (string) $data['komentar']);
                    Notification::make()
                        ->title('KPI berhasil ditolak')
                        ->body('KPI dikembalikan untuk revisi.')
                        ->success()
                        ->send();

                    return redirect(self::getUrl('index'));
                } catch (Throwable $exception) {
                    self::notifyError('Reject KPI gagal', $exception->getMessage());

                    return null;
                }
            });
    }

    public static function bulkApproveAction(): BulkAction
    {
        return BulkAction::make('bulk_approve')
            ->label('Bulk Approve')
            ->icon('heroicon-o-check')
            ->color('success')
            ->requiresConfirmation()
            ->action(function (Collection $records): mixed {
                $user = auth()->user();

                if (! $user instanceof User) {
                    self::notifyError('Bulk Approve gagal', 'User tidak terautentikasi.');

                    return null;
                }

                [$success, $failed] = self::processBulkReview($records, fn (Kpi $kpi) => app(KpiApprovalService::class)->approve($kpi, $user));
                self::notifyBulkResult('Bulk Approve selesai', $success, $failed);

                return redirect(self::getUrl('index'));
            });
    }

    public static function bulkRejectAction(): BulkAction
    {
        return BulkAction::make('bulk_reject')
            ->label('Bulk Reject')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->requiresConfirmation()
            ->schema([
                Textarea::make('komentar')
                    ->label('Komentar Reject')
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): mixed {
                $user = auth()->user();

                if (! $user instanceof User) {
                    self::notifyError('Bulk Reject gagal', 'User tidak terautentikasi.');

                    return null;
                }

                [$success, $failed] = self::processBulkReview($records, fn (Kpi $kpi) => app(KpiApprovalService::class)->reject($kpi, $user, (string) $data['komentar']));
                self::notifyBulkResult('Bulk Reject selesai', $success, $failed);

                return redirect(self::getUrl('index'));
            });
    }

    private static function canReviewRecord(Kpi $record): bool
    {
        return $record->status === 'submitted' && $record->current_approver_id === auth()->id();
    }

    /**
     * @param  Collection<int, Kpi>  $records
     * @return array{0:int,1:int}
     */
    private static function processBulkReview(Collection $records, callable $callback): array
    {
        $success = 0;
        $failed = 0;

        foreach ($records as $record) {
            if (! self::canReviewRecord($record)) {
                $failed++;

                continue;
            }

            try {
                $callback($record);
                $success++;
            } catch (Throwable) {
                $failed++;
            }
        }

        return [$success, $failed];
    }

    private static function notifyBulkResult(string $title, int $success, int $failed): void
    {
        Notification::make()
            ->title($title)
            ->body("Berhasil: {$success}, gagal: {$failed}.")
            ->color($failed > 0 ? 'warning' : 'success')
            ->send();
    }

    private static function notifyError(string $title, string $message): void
    {
        Notification::make()
            ->title($title)
            ->body($message)
            ->danger()
            ->send();
    }
}
