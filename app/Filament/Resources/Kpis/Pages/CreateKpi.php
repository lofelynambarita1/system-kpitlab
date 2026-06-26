<?php

namespace App\Filament\Resources\Kpis\Pages;

use App\Filament\Resources\Kpis\KpiResource;
use App\Models\Kpi;
use Illuminate\Validation\ValidationException;
use Filament\Resources\Pages\CreateRecord;

class CreateKpi extends CreateRecord
{
    protected static string $resource = KpiResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['employee_id'] = auth()->id();
        $data['status'] = 'draft';
        $data['current_approver_id'] = null;
        $data['total_cuti'] = $data['total_cuti'] ?? 0;

        if (! empty($data['kpi_period_id']) && Kpi::query()
            ->where('employee_id', auth()->id())
            ->where('kpi_period_id', (int) $data['kpi_period_id'])
            ->exists()) {
            throw ValidationException::withMessages([
                'kpi_period_id' => 'Anda sudah memiliki KPI untuk periode ini.',
            ]);
        }

        if (! empty($data['perilaku']) && is_array($data['perilaku'])) {
            $data['perilaku'] = KpiResource::sanitizePerilakuRows((array) $data['perilaku']);
        }

        $targetData = KpiResource::targetDataForForm(
            isset($data['kpi_period_id']) ? (int) $data['kpi_period_id'] : null,
            $data['total_cuti']
        );

        $data['hari_kerja_efektif'] = $targetData['hari_kerja_efektif'];
        $data['target_point_minimal'] = $targetData['target_point_minimal'];

        return $data;
    }
}
