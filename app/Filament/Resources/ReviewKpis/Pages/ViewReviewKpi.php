<?php

namespace App\Filament\Resources\ReviewKpis\Pages;

use App\Filament\Resources\ReviewKpis\ReviewKpiResource;
use Filament\Resources\Pages\ViewRecord;

class ViewReviewKpi extends ViewRecord
{
    protected static string $resource = ReviewKpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReviewKpiResource::approveAction(),
            ReviewKpiResource::rejectAction(),
        ];
    }
}
