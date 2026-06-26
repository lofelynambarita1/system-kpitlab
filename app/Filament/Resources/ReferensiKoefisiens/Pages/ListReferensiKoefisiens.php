<?php

namespace App\Filament\Resources\ReferensiKoefisiens\Pages;

use App\Filament\Resources\ReferensiKoefisiens\ReferensiKoefisienResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReferensiKoefisiens extends ListRecords
{
    protected static string $resource = ReferensiKoefisienResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
