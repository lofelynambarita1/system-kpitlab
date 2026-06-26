<?php

namespace App\Filament\Resources\AspekPerilakus\Pages;

use App\Filament\Resources\AspekPerilakus\AspekPerilakuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAspekPerilakus extends ListRecords
{
    protected static string $resource = AspekPerilakuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Aspek Perilaku'),
        ];
    }
}
