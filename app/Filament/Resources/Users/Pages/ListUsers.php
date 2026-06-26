<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Imports\UsersImport;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import_user')
                ->label('Import User')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading('Import User Excel')
                ->visible(fn (): bool => auth()->user()?->can('import', User::class) ?? false)
                ->schema([
                    Select::make('mode')
                        ->label('Mode')
                        ->options([
                            'preview' => 'Preview / Validasi saja',
                            'import' => 'Import User Valid',
                        ])
                        ->default('preview')
                        ->required(),
                    FileUpload::make('file')
                        ->label('File Excel/CSV')
                        ->disk('local')
                        ->directory('imports/users')
                        ->acceptedFileTypes([
                            'text/csv',
                            'application/csv',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $admin = auth()->user();

                    if (! $admin instanceof User) {
                        Notification::make()
                            ->title('Import user gagal')
                            ->body('User tidak terautentikasi.')
                            ->danger()
                            ->send();

                        return;
                    }

                    try {
                        $filePath = (string) $data['file'];
                        $persistUsers = ($data['mode'] ?? 'preview') === 'import';
                        $import = new UsersImport(
                            admin: $admin,
                            fileName: basename($filePath),
                            persistUsers: $persistUsers,
                        );

                        Excel::import($import, $filePath, 'local');

                        $summary = $import->getSummary();
                        $importPengguna = $import->getImportPengguna();
                        $modeLabel = $persistUsers ? 'Import' : 'Preview';

                        Notification::make()
                            ->title("{$modeLabel} user selesai")
                            ->body("Import ID: {$importPengguna?->id}. Total: {$summary['total']}, valid/berhasil: {$summary['valid']}, gagal: {$summary['failed']}.")
                            ->color($summary['failed'] > 0 ? 'warning' : 'success')
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Import user gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
