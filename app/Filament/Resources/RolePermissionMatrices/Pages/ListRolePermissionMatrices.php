<?php

namespace App\Filament\Resources\RolePermissionMatrices\Pages;

use App\Filament\Resources\RolePermissionMatrices\RolePermissionMatrixResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

class ListRolePermissionMatrices extends Page
{
    protected static string $resource = RolePermissionMatrixResource::class;

    protected static ?string $title = 'Role Permission Matrix';

    protected string $view = 'filament.resources.role-permission-matrices.pages.list-role-permission-matrices';

    /** @var array<int, array{id: int, code: string, label: string}> */
    public array $roles = [];

    /** @var array<string, array<int, array{id: int, code: string, label: string}>> */
    public array $permissionGroups = [];

    /** @var array<int, array<int, bool>> */
    public array $matrix = [];

    public function mount(): void
    {
        $this->loadMatrix();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveMatrix')
                ->label('Simpan Matrix')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function rolePermissionCount(int $roleId): int
    {
        return collect($this->permissionGroups)
            ->flatten(1)
            ->filter(fn (array $permission): bool => (bool) ($this->matrix[$permission['id']][$roleId] ?? false))
            ->count();
    }

    public function isRoleFullySelected(int $roleId): bool
    {
        $permissionIds = collect($this->permissionGroups)
            ->flatten(1)
            ->pluck('id');

        return $permissionIds->isNotEmpty()
            && $permissionIds->every(fn (int $permissionId): bool => (bool) ($this->matrix[$permissionId][$roleId] ?? false));
    }

    public function toggleRolePermissions(int $roleId): void
    {
        $shouldCheck = ! $this->isRoleFullySelected($roleId);

        foreach ($this->permissionGroups as $permissions) {
            foreach ($permissions as $permission) {
                $this->matrix[$permission['id']][$roleId] = $shouldCheck;
            }
        }
    }

    public function isModuleFullySelected(string $module): bool
    {
        $permissions = collect($this->permissionGroups[$module] ?? []);
        $roleIds = collect($this->roles)->pluck('id');

        return $permissions->isNotEmpty()
            && $roleIds->isNotEmpty()
            && $permissions->every(fn (array $permission): bool => $roleIds
                ->every(fn (int $roleId): bool => (bool) ($this->matrix[$permission['id']][$roleId] ?? false)));
    }

    public function toggleModulePermissions(string $module): void
    {
        $shouldCheck = ! $this->isModuleFullySelected($module);

        foreach (($this->permissionGroups[$module] ?? []) as $permission) {
            foreach ($this->roles as $role) {
                $this->matrix[$permission['id']][$role['id']] = $shouldCheck;
            }
        }
    }

    public function save(): void
    {
        $roleIds = collect($this->roles)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $permissionIds = collect($this->permissionGroups)
            ->flatten(1)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        DB::transaction(function () use ($roleIds, $permissionIds): void {
            Role::query()
                ->whereIn('id', $roleIds)
                ->whereIn('code', RolePermissionMatrixResource::roleCodes())
                ->get()
                ->each(function (Role $role) use ($permissionIds): void {
                    $checkedPermissionIds = collect($permissionIds)
                        ->filter(fn (int $permissionId): bool => (bool) ($this->matrix[$permissionId][$role->id] ?? false))
                        ->values()
                        ->all();

                    $role->permissions()->sync($checkedPermissionIds);
                });
        });

        $this->loadMatrix();

        Notification::make()
            ->title('Matrix permission berhasil disimpan')
            ->success()
            ->send();
    }

    private function loadMatrix(): void
    {
        $roles = Role::query()
            ->whereIn('code', RolePermissionMatrixResource::roleCodes())
            ->orderByRaw("CASE code
                WHEN 'ROLE_ASSOCIATE' THEN 1
                WHEN 'ROLE_INTERMEDIATE' THEN 2
                WHEN 'ROLE_SENIOR' THEN 3
                WHEN 'ROLE_PRINCIPLE' THEN 4
                WHEN 'ROLE_LEAD' THEN 5
                WHEN 'ROLE_LEAD_HR' THEN 6
                WHEN 'ROLE_MANAGER' THEN 7
                ELSE 99 END")
            ->get();

        $this->roles = $roles
            ->map(fn (Role $role): array => [
                'id' => (int) $role->id,
                'code' => $role->code,
                'label' => RolePermissionMatrixResource::roleLabelByCode($role->code, $role->name),
            ])
            ->all();

        $permissionsByCode = Permission::query()
            ->whereIn('code', RolePermissionMatrixResource::permissionCodes())
            ->get()
            ->keyBy('code');

        $this->permissionGroups = [];

        foreach (RolePermissionMatrixResource::permissionGroups() as $group => $codes) {
            foreach ($codes as $code) {
                $permission = $permissionsByCode->get($code);

                if (! $permission instanceof Permission) {
                    continue;
                }

                $this->permissionGroups[$group][] = [
                    'id' => (int) $permission->id,
                    'code' => $permission->code,
                    'label' => RolePermissionMatrixResource::permissionLabelByCode($permission->code, $permission->name),
                ];
            }
        }

        $roleIds = collect($this->roles)->pluck('id')->all();
        $permissionIds = collect($this->permissionGroups)->flatten(1)->pluck('id')->all();

        $checked = RolePermission::query()
            ->whereIn('role_id', $roleIds)
            ->whereIn('permission_id', $permissionIds)
            ->get()
            ->mapWithKeys(fn (RolePermission $rolePermission): array => [
                $rolePermission->permission_id . ':' . $rolePermission->role_id => true,
            ]);

        $this->matrix = [];

        foreach ($permissionIds as $permissionId) {
            foreach ($roleIds as $roleId) {
                $this->matrix[(int) $permissionId][(int) $roleId] = $checked->has($permissionId . ':' . $roleId);
            }
        }
    }
}
