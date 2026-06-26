<?php

namespace App\Filament\Resources\MasterKonfigurasiKpis\Pages;

use App\Filament\Resources\MasterKonfigurasiKpis\MasterKonfigurasiKpiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterKonfigurasiKpis extends ListRecords
{
    protected static string $resource = MasterKonfigurasiKpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
