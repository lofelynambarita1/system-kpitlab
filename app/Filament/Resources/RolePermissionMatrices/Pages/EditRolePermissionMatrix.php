<?php

namespace App\Filament\Resources\RolePermissionMatrices\Pages;

use App\Filament\Resources\RolePermissionMatrices\RolePermissionMatrixResource;
use App\Models\Permission;
use Filament\Resources\Pages\EditRecord;

class EditRolePermissionMatrix extends EditRecord
{
    protected static string $resource = RolePermissionMatrixResource::class;

    /** @var array<int, int> */
    private array $permissionIds = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['permission_ids'] = $this->record->permissions()
            ->whereIn('code', RolePermissionMatrixResource::permissionCodes())
            ->pluck('permissions.id')
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $validPermissionIds = Permission::query()
            ->whereIn('code', RolePermissionMatrixResource::permissionCodes())
            ->pluck('id')
            ->map(fn (int $id): int => $id)
            ->all();

        $this->permissionIds = collect($data['permission_ids'] ?? [])
            ->map(fn (mixed $id): int => (int) $id)
            ->intersect($validPermissionIds)
            ->values()
            ->all();

        unset($data['permission_ids']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->permissions()->sync($this->permissionIds);
    }
}
