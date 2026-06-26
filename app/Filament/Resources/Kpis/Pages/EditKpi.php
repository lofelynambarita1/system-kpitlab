<?php

namespace App\Filament\Resources\Kpis\Pages;

use App\Filament\Resources\Kpis\KpiResource;
use App\Models\Kpi;
use App\Services\Kpi\KpiApprovalService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;

class EditKpi extends EditRecord
{
    protected static string $resource = KpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['perilaku']) && is_array($data['perilaku'])) {
            $data['perilaku'] = KpiResource::sanitizePerilakuRows((array) $data['perilaku']);
        }

        $targetData = KpiResource::targetDataForForm(
            isset($data['kpi_period_id']) ? (int) $data['kpi_period_id'] : (int) $this->record->kpi_period_id,
            $data['total_cuti'] ?? $this->record->total_cuti
        );

        $data['hari_kerja_efektif'] = $targetData['hari_kerja_efektif'];
        $data['target_point_minimal'] = $targetData['target_point_minimal'];

        return $data;
    }

    protected function authorizeAccess(): void
    {
        /** @var Kpi $record */
        $record = $this->record;

        static::getResource()::authorize('update', $record);
    }
}
