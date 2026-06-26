<?php

namespace App\Filament\Resources\RolePermissionMatrices;

use App\Filament\Resources\RolePermissionMatrices\Pages\ListRolePermissionMatrices;
use App\Models\Permission;
use App\Models\Role;
use Filament\Forms\Components\CheckboxList;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RolePermissionMatrixResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $modelLabel = 'Role Permission Matrix';

    protected static ?string $pluralModelLabel = 'Role Permission Matrix';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('code', self::roleCodes())
            ->with('permissions')
            ->orderByRaw("CASE code
                WHEN 'ROLE_ASSOCIATE' THEN 1
                WHEN 'ROLE_INTERMEDIATE' THEN 2
                WHEN 'ROLE_SENIOR' THEN 3
                WHEN 'ROLE_PRINCIPLE' THEN 4
                WHEN 'ROLE_LEAD' THEN 5
                WHEN 'ROLE_LEAD_HR' THEN 6
                WHEN 'ROLE_MANAGER' THEN 7
                ELSE 99 END");
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() ?? false;
    }

    public static function canViewAny(): bool
    {
        return self::canAccess();
    }

    public static function canEdit($record): bool
    {
        return self::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Permission per Role')
                ->description('Perubahan permission akan memengaruhi akses menu/resource Filament yang memakai permission terkait.')
                ->schema([
                    CheckboxList::make('permission_ids')
                        ->label('Permissions')
                        ->options(fn (): array => self::groupedPermissionOptions())
                        ->columns(2)
                        ->searchable()
                        ->bulkToggleable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Role')->searchable(),
                TextColumn::make('permissions.code')
                    ->label('Permissions')
                    ->badge()
                    ->separator(',')
                    ->formatStateUsing(fn (string $state): string => self::permissionLabelByCode($state))
                    ->wrap(),
            ])
            ->actions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRolePermissionMatrices::route('/'),
        ];
    }

    /** @return array<int, string> */
    public static function roleCodes(): array
    {
        return [
            'ROLE_ASSOCIATE',
            'ROLE_INTERMEDIATE',
            'ROLE_SENIOR',
            'ROLE_PRINCIPLE',
            'ROLE_LEAD',
            'ROLE_LEAD_HR',
            'ROLE_MANAGER',
        ];
    }

    /** @return array<int, string> */
    public static function groupedPermissionOptions(): array
    {
        return Permission::query()
            ->whereIn('code', self::permissionCodes())
            ->orderBy('module')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (Permission $permission): array => [
                $permission->id => self::moduleLabel($permission->module) . ' - ' . self::permissionLabelByCode($permission->code),
            ])
            ->all();
    }

    /** @return array<int, string> */
    public static function permissionCodes(): array
    {
        return collect(self::permissionGroups())
            ->flatten()
            ->values()
            ->all();
    }

    /** @return array<string, array<int, string>> */
    public static function permissionGroups(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view',
            ],
            'KPI' => [
                'kpi.view_own',
                'kpi.create',
                'kpi.update_draft',
                'kpi.submit',
            ],
            'Review KPI' => [
                'review_kpi.lead',
                'review_kpi.lead_hr',
                'review_kpi.manager',
                'review_kpi.bulk',
            ],
            'History' => [
                'history_kpi.view',
            ],
            'Export' => [
                'export_kpi.generate',
            ],
            'User Management' => [
                'management_user.view',
                'management_user.create',
                'management_user.update',
                'management_user.delete',
                'management_user.import',
            ],
            'Notifications' => [
                'notification.view',
            ],
            'Role Management' => [
                'role_user.manage',
            ],
            'Data Master KPI' => [
                'data_master_kpi.update',
            ],
        ];
    }

    public static function roleLabelByCode(string $code, ?string $fallback = null): string
    {
        return match ($code) {
            'ROLE_ASSOCIATE' => 'Associate',
            'ROLE_INTERMEDIATE' => 'Intermediate',
            'ROLE_SENIOR' => 'Senior',
            'ROLE_PRINCIPLE' => 'Principle',
            'ROLE_LEAD' => 'Lead',
            'ROLE_LEAD_HR' => 'Lead HR',
            'ROLE_MANAGER' => 'Manager',
            default => $fallback ?? str($code)->replace(['ROLE_', '_'], ['', ' '])->headline()->toString(),
        };
    }

    public static function permissionLabelByCode(string $code, ?string $fallback = null): string
    {
        return match ($code) {
            'dashboard.view' => 'Dashboard',
            'kpi.view_own' => 'Lihat KPI',
            'kpi.create' => 'Buat KPI',
            'kpi.update_draft' => 'Edit KPI Draft/Revisi',
            'kpi.submit' => 'Submit KPI',
            'history_kpi.view' => 'Lihat History KPI',
            'review_kpi.lead' => 'Review KPI Lead',
            'review_kpi.lead_hr' => 'Review KPI Lead HR',
            'review_kpi.manager' => 'Review KPI Manager',
            'review_kpi.bulk' => 'Bulk Review KPI',
            'export_kpi.generate' => 'Export KPI',
            'management_user.view' => 'Lihat User',
            'management_user.create' => 'Tambah User',
            'management_user.update' => 'Edit User',
            'management_user.delete' => 'Nonaktifkan User',
            'management_user.import' => 'Import User',
            'role_user.manage' => 'Kelola Role & Permission',
            'notification.view' => 'View Notifications',
            'data_master_kpi.update' => 'Kelola Data Master KPI',
            default => $fallback ?? str($code)->replace(['_', '.'], ' ')->headline()->toString(),
        };
    }

    private static function moduleLabel(?string $module): string
    {
        return match ($module) {
            'dashboard' => 'Dashboard',
            'kpi' => 'KPI',
            'review' => 'Review KPI',
            'history' => 'History',
            'report' => 'Export',
            'user' => 'User Management',
            'notification' => 'Notifications',
            'data_master' => 'Data Master KPI',
            default => 'Lainnya',
        };
    }
}