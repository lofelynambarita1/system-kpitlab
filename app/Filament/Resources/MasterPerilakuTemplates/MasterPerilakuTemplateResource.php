<?php

namespace App\Filament\Resources\MasterPerilakuTemplates;

use App\Filament\Resources\MasterPerilakuTemplates\Pages\CreateMasterPerilakuTemplate;
use App\Filament\Resources\MasterPerilakuTemplates\Pages\EditMasterPerilakuTemplate;
use App\Filament\Resources\MasterPerilakuTemplates\Pages\ListMasterPerilakuTemplates;
use App\Models\MasterPerilakuTemplate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MasterPerilakuTemplateResource extends Resource
{
    protected static ?string $model = MasterPerilakuTemplate::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';
    protected static ?string $modelLabel = 'Template Perilaku';
    protected static ?string $pluralModelLabel = 'Template Perilaku';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template Perilaku')->schema([
                TextInput::make('nama_template')->required()->maxLength(100),
                Textarea::make('deskripsi')->columnSpanFull(),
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
            TextColumn::make('nama_template')->searchable()->sortable(),
            TextColumn::make('aktif')->badge()->sortable(),
            TextColumn::make('version')->sortable(),
            TextColumn::make('effective_from')->date(),
            TextColumn::make('effective_until')->date(),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMasterPerilakuTemplates::route('/'), 'create' => CreateMasterPerilakuTemplate::route('/create'), 'edit' => EditMasterPerilakuTemplate::route('/{record}/edit')];
    }
}
