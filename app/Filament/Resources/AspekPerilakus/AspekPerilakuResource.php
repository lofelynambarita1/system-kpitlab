<?php

namespace App\Filament\Resources\AspekPerilakus;

use App\Filament\Resources\AspekPerilakus\Pages\CreateAspekPerilaku;
use App\Filament\Resources\AspekPerilakus\Pages\EditAspekPerilaku;
use App\Filament\Resources\AspekPerilakus\Pages\ListAspekPerilakus;
use App\Models\MasterPerilakuTemplateItem;
use App\Models\RolePerilakuTemplate;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AspekPerilakuResource extends Resource
{
    protected static ?string $model = MasterPerilakuTemplateItem::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | \UnitEnum | null $navigationGroup = 'Data Master KPI';

    protected static ?string $navigationLabel = 'Aspek Perilaku';

    protected static ?string $modelLabel = 'Aspek Perilaku';

    protected static ?string $pluralModelLabel = 'Aspek Perilaku';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Aspek Perilaku per Role')->schema([
                Select::make('template_id')
                    ->label('Role')
                    ->options(fn (): array => self::roleTemplateOptions())
                    ->searchable()
                    ->required(),
                TextInput::make('urutan')
                    ->label('No / Urutan')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),
                TextInput::make('aspek_perilaku')
                    ->label('Aspek Kinerja')
                    ->required()
                    ->maxLength(100),
                Textarea::make('definisi')
                    ->label('Definisi')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('minimum_capaian_indikator')
                    ->label('Minimum Capaian')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5)
                    ->required(),
                Textarea::make('minimum_capaian_keterangan')
                    ->label('Keterangan Minimum Capaian')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('indikator_1')->label('Indikator 1')->required(),
                Textarea::make('indikator_2')->label('Indikator 2')->required(),
                Textarea::make('indikator_3')->label('Indikator 3')->required(),
                Textarea::make('indikator_4')->label('Indikator 4')->required(),
                Textarea::make('indikator_5')->label('Indikator 5')->required(),
                Toggle::make('aktif')->label('Aktif')->default(true),
                TextInput::make('version')->numeric()->minValue(1)->default(1)->required(),
                DatePicker::make('effective_from'),
                DatePicker::make('effective_until'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('template.roleMappings.role'))
            ->columns([
                TextColumn::make('urutan')->label('No / Urutan')->sortable(),
                TextColumn::make('aspek_perilaku')->label('Aspek Kinerja')->searchable()->sortable()->wrap(),
                TextColumn::make('definisi')->label('Definisi')->limit(80)->wrap()->toggleable(),
                TextColumn::make('minimum_capaian_indikator')->label('Minimum Capaian')->sortable(),
                TextColumn::make('indikator_1')->label('Indikator 1')->limit(60)->wrap()->toggleable(),
                TextColumn::make('indikator_2')->label('Indikator 2')->limit(60)->wrap()->toggleable(),
                TextColumn::make('indikator_3')->label('Indikator 3')->limit(60)->wrap()->toggleable(),
                TextColumn::make('indikator_4')->label('Indikator 4')->limit(60)->wrap()->toggleable(),
                TextColumn::make('indikator_5')->label('Indikator 5')->limit(60)->wrap()->toggleable(),
                TextColumn::make('aktif')->label('Aktif')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('template_id')
                    ->label('Pilih Role')
                    ->options(fn (): array => self::roleTemplateOptions())
                    ->default(fn (): ?int => self::defaultRoleTemplateId()),
            ])
            ->defaultSort('urutan')
            ->actions([
                EditAction::make()->label('Edit'),
            ]);
    }

    /** @return array<int, string> */
    public static function roleTemplateOptions(): array
    {
        return RolePerilakuTemplate::query()
            ->with(['role', 'template'])
            ->where('aktif', true)
            ->whereHas('role', fn (Builder $query): Builder => $query->whereIn('code', self::managedRoleCodes()))
            ->whereHas('template', fn (Builder $query): Builder => $query->where('aktif', true))
            ->get()
            ->sortBy(fn (RolePerilakuTemplate $mapping): int => array_search($mapping->role?->code, self::managedRoleCodes(), true) ?: 0)
            ->mapWithKeys(fn (RolePerilakuTemplate $mapping): array => [$mapping->template_id => $mapping->role?->name ?? $mapping->template?->nama_template])
            ->all();
    }

    public static function defaultRoleTemplateId(): ?int
    {
        return RolePerilakuTemplate::query()
            ->where('aktif', true)
            ->whereHas('role', fn (Builder $query): Builder => $query->where('code', 'ROLE_ASSOCIATE'))
            ->orderByDesc('version')
            ->value('template_id');
    }

    /** @return array<int, string> */
    private static function managedRoleCodes(): array
    {
        return ['ROLE_ASSOCIATE', 'ROLE_INTERMEDIATE', 'ROLE_SENIOR', 'ROLE_PRINCIPLE', 'ROLE_LEAD', 'ROLE_LEAD_HR'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAspekPerilakus::route('/'),
            'create' => CreateAspekPerilaku::route('/create'),
            'edit' => EditAspekPerilaku::route('/{record}/edit'),
        ];
    }
}
