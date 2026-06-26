<?php

namespace App\Filament\Resources\MasterPerilakuTemplates\Pages;

use App\Filament\Resources\MasterPerilakuTemplates\MasterPerilakuTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterPerilakuTemplates extends ListRecords
{
    protected static string $resource = MasterPerilakuTemplateResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
