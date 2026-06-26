<?php

namespace App\Filament\Resources\MasterBobotKpis\Pages;

use App\Filament\Resources\MasterBobotKpis\MasterBobotKpiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterBobotKpis extends ListRecords
{
    protected static string $resource = MasterBobotKpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
