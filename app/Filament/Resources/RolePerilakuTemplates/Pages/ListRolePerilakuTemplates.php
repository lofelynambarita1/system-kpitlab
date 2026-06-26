<?php

namespace App\Filament\Resources\RolePerilakuTemplates\Pages;

use App\Filament\Resources\RolePerilakuTemplates\RolePerilakuTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRolePerilakuTemplates extends ListRecords
{
    protected static string $resource = RolePerilakuTemplateResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
