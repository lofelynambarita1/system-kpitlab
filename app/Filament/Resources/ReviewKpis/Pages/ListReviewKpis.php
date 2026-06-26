<?php

namespace App\Filament\Resources\ReviewKpis\Pages;

use App\Exports\KpiExport;
use App\Filament\Resources\ReviewKpis\ReviewKpiResource;
use App\Models\KpiPeriod;
use App\Models\Role;
use App\Models\User;
use App\Services\History\ActivityHistoryService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListReviewKpis extends ListRecords
{
    protected static string $resource = ReviewKpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_kpi')
                ->label('Export KPI')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => Gate::allows('export-kpi'))
                ->schema([
                    Select::make('year')
                        ->label('Tahun')
                        ->options(fn (): array => KpiPeriod::query()
                            ->distinct()
                            ->orderByDesc('year')
                            ->pluck('year', 'year')
                            ->all())
                        ->searchable(),
                    Select::make('quarter')
                        ->label('Quarter')
                        ->options([
                            'Q1' => 'Q1',
                            'Q2' => 'Q2',
                            'Q3' => 'Q3',
                            'Q4' => 'Q4',
                        ]),
                    Select::make('status')
                        ->label('Status')
                        ->options([
                            'draft' => 'Draft',
                            'submitted' => 'Submitted',
                            'need_revision' => 'Need Revision',
                            'approved' => 'Approved',
                        ]),
                    Select::make('employee_id')
                        ->label('Employee')
                        ->options(fn (): array => User::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable(),
                    Select::make('role_id')
                        ->label('Role')
                        ->options(fn (): array => Role::query()
                            ->whereIn('code', [
                                'ROLE_ASSOCIATE',
                                'ROLE_INTERMEDIATE',
                                'ROLE_SENIOR',
                                'ROLE_PRINCIPLE',
                                'ROLE_LEAD',
                                'ROLE_LEAD_HR',
                                'ROLE_MANAGER',
                                'ROLE_ADMIN',
                            ])
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable(),
                    Select::make('divisi')
                        ->label('Divisi')
                        ->options(fn (): array => User::query()
                            ->whereNotNull('divisi')
                            ->distinct()
                            ->orderBy('divisi')
                            ->pluck('divisi', 'divisi')
                            ->all())
                        ->searchable(),
                ])
                ->action(function (array $data): BinaryFileResponse | null {
                    $user = auth()->user();

                    if (! $user instanceof User) {
                        Notification::make()
                            ->title('Export KPI gagal')
                            ->body('User tidak terautentikasi.')
                            ->danger()
                            ->send();

                        return null;
                    }

                    if (! Gate::allows('export-kpi')) {
                        Notification::make()
                            ->title('Export KPI gagal')
                            ->body('Anda tidak memiliki akses export KPI.')
                            ->danger()
                            ->send();

                        return null;
                    }

                    $filters = array_filter($data, fn ($value): bool => filled($value));
                    $fileName = 'kpi-export-' . now()->format('Ymd-His') . '.xlsx';

                    app(ActivityHistoryService::class)->logKpiExported($user, $filters + [
                        'file_name' => $fileName,
                    ]);

                    return Excel::download(new KpiExport($filters), $fileName);
                }),
        ];
    }
}
