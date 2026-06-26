<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Resources\Permissions\Pages\ListPermissions;
use App\Filament\Resources\Permissions\Pages\ViewPermission;
use App\Models\Permission;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PermissionResource extends Resource
{
    protected static ?string $model = Permission::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'Management User';

    protected static ?string $modelLabel = 'Permission';

    protected static ?string $pluralModelLabel = 'Permissions';

    protected static ?string $recordTitleAttribute = 'code';

    protected static bool $shouldRegisterNavigation = false;

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Permission')
                    ->schema([
                        TextEntry::make('code')->label('Kode'),
                        TextEntry::make('name')->label('Nama Permission'),
                        TextEntry::make('module')->label('Module')->placeholder('-'),
                        TextEntry::make('description')->label('Deskripsi')->placeholder('-'),
                        TextEntry::make('roles.name')->label('Roles')->badge()->separator(','),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama Permission')->searchable()->sortable(),
                TextColumn::make('module')->label('Module')->searchable()->sortable(),
                TextColumn::make('roles_count')->label('Jumlah Role')->counts('roles')->sortable(),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->label('Module')
                    ->options(fn (): array => Permission::query()
                        ->whereNotNull('module')
                        ->distinct()
                        ->orderBy('module')
                        ->pluck('module', 'module')
                        ->all()),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPermissions::route('/'),
            'view' => ViewPermission::route('/{record}'),
        ];
    }
}
