<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Models\Role;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shield-check';

    protected static string | \UnitEnum | null $navigationGroup = 'Management User';

    protected static ?string $modelLabel = 'Role';

    protected static ?string $pluralModelLabel = 'Roles';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $shouldRegisterNavigation = false;

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Role')
                    ->schema([
                        TextEntry::make('code')->label('Kode'),
                        TextEntry::make('name')->label('Nama Role'),
                        TextEntry::make('group_actor')->label('Group Actor'),
                        TextEntry::make('alur_submit_kpi')->label('Alur Submit KPI')->placeholder('-'),
                        TextEntry::make('urutan_approval')->label('Urutan Approval')->placeholder('-'),
                        TextEntry::make('terlibat_penilaian')->label('Terlibat Penilaian')->badge(),
                        TextEntry::make('permissions.code')->label('Permissions')->badge()->separator(','),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama Role')->searchable()->sortable(),
                TextColumn::make('group_actor')->label('Group Actor')->searchable()->sortable(),
                TextColumn::make('users_count')->label('Jumlah User')->counts('users')->sortable(),
                TextColumn::make('permissions_count')->label('Jumlah Permission')->counts('permissions')->sortable(),
                TextColumn::make('terlibat_penilaian')->label('Terlibat Penilaian')->badge(),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'view' => ViewRole::route('/{record}'),
        ];
    }
}
