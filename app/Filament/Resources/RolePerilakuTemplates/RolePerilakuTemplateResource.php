<?php

namespace App\Filament\Resources\RolePerilakuTemplates;

use App\Filament\Resources\RolePerilakuTemplates\Pages\CreateRolePerilakuTemplate;
use App\Filament\Resources\RolePerilakuTemplates\Pages\EditRolePerilakuTemplate;
use App\Filament\Resources\RolePerilakuTemplates\Pages\ListRolePerilakuTemplates;
use App\Models\MasterPerilakuTemplate;
use App\Models\Role;
use App\Models\RolePerilakuTemplate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolePerilakuTemplateResource extends Resource
{
    protected static ?string $model = RolePerilakuTemplate::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-link';
    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';
    protected static ?string $modelLabel = 'Mapping Role Template Perilaku';
    protected static ?string $pluralModelLabel = 'Mapping Role Template Perilaku';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mapping Role ke Template')->schema([
                Select::make('role_id')->options(fn () => Role::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
                Select::make('template_id')->options(fn () => MasterPerilakuTemplate::query()->orderBy('nama_template')->pluck('nama_template', 'id')->all())->searchable()->required(),
                Toggle::make('aktif')->default(true),
                TextInput::make('version')->numeric()->minValue(1)->default(1)->required(),
                DatePicker::make('effective_from'),
                DatePicker::make('effective_until'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('role.name')->label('Role')->searchable()->sortable(),
            TextColumn::make('template.nama_template')->label('Template')->searchable()->sortable(),
            TextColumn::make('aktif')->badge()->sortable(),
            TextColumn::make('version')->sortable(),
            TextColumn::make('effective_from')->date(),
            TextColumn::make('effective_until')->date(),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRolePerilakuTemplates::route('/'), 'create' => CreateRolePerilakuTemplate::route('/create'), 'edit' => EditRolePerilakuTemplate::route('/{record}/edit')];
    }
}
