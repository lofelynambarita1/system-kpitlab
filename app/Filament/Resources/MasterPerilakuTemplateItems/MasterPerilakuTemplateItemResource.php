<?php

namespace App\Filament\Resources\MasterPerilakuTemplateItems;

use App\Filament\Resources\MasterPerilakuTemplateItems\Pages\CreateMasterPerilakuTemplateItem;
use App\Filament\Resources\MasterPerilakuTemplateItems\Pages\EditMasterPerilakuTemplateItem;
use App\Filament\Resources\MasterPerilakuTemplateItems\Pages\ListMasterPerilakuTemplateItems;
use App\Models\MasterPerilakuTemplate;
use App\Models\MasterPerilakuTemplateItem;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MasterPerilakuTemplateItemResource extends Resource
{
    protected static ?string $model = MasterPerilakuTemplateItem::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-list-bullet';
    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';
    protected static ?string $modelLabel = 'Aspek Template Perilaku';
    protected static ?string $pluralModelLabel = 'Aspek Template Perilaku';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Aspek Template Perilaku')->schema([
                Select::make('template_id')->options(fn () => MasterPerilakuTemplate::query()->orderBy('nama_template')->pluck('nama_template', 'id')->all())->searchable()->required(),
                TextInput::make('aspek_perilaku')->required()->maxLength(100),
                Textarea::make('definisi')->required()->columnSpanFull(),
                TextInput::make('minimum_capaian_indikator')->numeric()->minValue(1)->maxValue(5)->required(),
                Textarea::make('minimum_capaian_keterangan')->required()->columnSpanFull(),
                Textarea::make('indikator_1')->required(),
                Textarea::make('indikator_2')->required(),
                Textarea::make('indikator_3')->required(),
                Textarea::make('indikator_4')->required(),
                Textarea::make('indikator_5')->required(),
                TextInput::make('urutan')->numeric()->minValue(1)->default(1)->required(),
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
            TextColumn::make('template.nama_template')->label('Template')->searchable()->sortable(),
            TextColumn::make('urutan')->sortable(),
            TextColumn::make('aspek_perilaku')->searchable()->sortable(),
            TextColumn::make('minimum_capaian_indikator')->label('Min')->sortable(),
            TextColumn::make('aktif')->badge()->sortable(),
            TextColumn::make('version')->sortable(),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMasterPerilakuTemplateItems::route('/'), 'create' => CreateMasterPerilakuTemplateItem::route('/create'), 'edit' => EditMasterPerilakuTemplateItem::route('/{record}/edit')];
    }
}
