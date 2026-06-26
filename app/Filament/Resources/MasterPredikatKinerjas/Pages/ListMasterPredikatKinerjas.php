<?php

namespace App\Filament\Resources\MasterPredikatKinerjas\Pages;

use App\Filament\Resources\MasterPredikatKinerjas\MasterPredikatKinerjaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterPredikatKinerjas extends ListRecords
{
    protected static string $resource = MasterPredikatKinerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
