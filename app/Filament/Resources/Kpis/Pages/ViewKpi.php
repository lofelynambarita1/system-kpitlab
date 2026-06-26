<?php

namespace App\Filament\Resources\Kpis\Pages;

use App\Filament\Resources\Kpis\KpiResource;
use App\Services\Kpi\KpiApprovalService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewKpi extends ViewRecord
{
    protected static string $resource = KpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => auth()->user()?->can('update', $this->record) ?? false),
            Action::make('submit_kpi')
                ->label('Submit KPI')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => auth()->user()?->can('submit', $this->record) ?? false)
                ->action(function (KpiApprovalService $approvalService): void {
                    try {
                        $user = auth()->user();

                        if (! $user) {
                            Notification::make()
                                ->title('Submit KPI gagal')
                                ->body('User tidak terautentikasi.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $kpi = $approvalService->submit($this->record, $user);

                        Notification::make()
                            ->title('KPI berhasil disubmit')
                            ->body('KPI telah dikirim ke approver berikutnya.')
                            ->success()
                            ->send();

                        $this->redirect(static::getResource()::getUrl('view', ['record' => $kpi]));
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Submit KPI gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
