<?php

namespace App\Filament\Resources\MasterPerilakuTemplateItems\Pages;

use App\Filament\Resources\MasterPerilakuTemplateItems\MasterPerilakuTemplateItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterPerilakuTemplateItems extends ListRecords
{
    protected static string $resource = MasterPerilakuTemplateItemResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
