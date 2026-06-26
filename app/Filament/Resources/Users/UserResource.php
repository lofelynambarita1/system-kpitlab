<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static string | \UnitEnum | null $navigationGroup = 'Management User';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Users';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data User')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(255),
                        TextInput::make('jabatan')
                            ->label('Jabatan')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('divisi')
                            ->label('Divisi')
                            ->required()
                            ->maxLength(100),
                        Select::make('role_id')
                            ->label('Role')
                            ->relationship(
                                name: 'role',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->whereIn('code', self::finalRoleCodes())
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('atasan_id')
                            ->label('Atasan')
                            ->relationship(
                                name: 'atasan',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query, ?User $record): Builder => $query
                                    ->where('status_akun', 'aktif')
                                    ->when($record, fn (Builder $query) => $query->whereKeyNot($record->id))
                            )
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('status_akun')
                            ->label('Status Akun')
                            ->options([
                                'aktif' => 'Aktif',
                                'nonaktif' => 'Nonaktif',
                            ])
                            ->default('aktif')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail User')
                    ->schema([
                        TextEntry::make('name')->label('Nama Lengkap'),
                        TextEntry::make('email')->label('Email'),
                        TextEntry::make('jabatan')->label('Jabatan'),
                        TextEntry::make('divisi')->label('Divisi'),
                        TextEntry::make('role.name')->label('Role'),
                        TextEntry::make('atasan.name')->label('Atasan')->placeholder('-'),
                        TextEntry::make('status_akun')->label('Status Akun')->badge(),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime(),
                        TextEntry::make('updated_at')->label('Diubah')->dateTime(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jabatan')
                    ->label('Jabatan')
                    ->searchable(),
                TextColumn::make('divisi')
                    ->label('Divisi')
                    ->searchable(),
                TextColumn::make('role.name')
                    ->label('Role')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('atasan.name')
                    ->label('Atasan')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('status_akun')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'aktif' ? 'success' : 'danger')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role_id')
                    ->label('Role')
                    ->options(fn (): array => Role::query()
                        ->whereIn('code', self::finalRoleCodes())
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),
                SelectFilter::make('status_akun')
                    ->label('Status Akun')
                    ->options([
                        'aktif' => 'Aktif',
                        'nonaktif' => 'Nonaktif',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('nonaktifkan')
                    ->label('Nonaktifkan')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->status_akun === 'aktif')
                    ->action(fn (User $record): bool => $record->update(['status_akun' => 'nonaktif'])),
                Action::make('aktifkan')
                    ->label('Aktifkan')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->status_akun === 'nonaktif')
                    ->action(fn (User $record): bool => $record->update(['status_akun' => 'aktif'])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('nonaktifkan_selected')
                        ->label('Nonaktifkan Selected')
                        ->icon('heroicon-o-user-minus')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records): mixed => $records->each->update(['status_akun' => 'nonaktif'])),
                ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function finalRoleCodes(): array
    {
        return [
            'ROLE_ASSOCIATE',
            'ROLE_INTERMEDIATE',
            'ROLE_SENIOR',
            'ROLE_PRINCIPLE',
            'ROLE_LEAD',
            'ROLE_LEAD_HR',
            'ROLE_MANAGER',
            'ROLE_ADMIN',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
