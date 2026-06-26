<?php

namespace App\Imports;

use App\Imports\Validation\UserImportRowValidator;
use App\Models\ImportPengguna;
use App\Models\ImportPenggunaDetail;
use App\Models\User;
use App\Services\History\ActivityHistoryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private ?ImportPengguna $importPengguna = null;

    /**
     * @var array{total:int,valid:int,invalid:int,imported:int,failed:int}
     */
    private array $summary = [
        'total' => 0,
        'valid' => 0,
        'invalid' => 0,
        'imported' => 0,
        'failed' => 0,
    ];

    public function __construct(
        private readonly User $admin,
        private readonly string $fileName,
        private readonly bool $persistUsers = false,
        private readonly UserImportRowValidator $validator = new UserImportRowValidator(),
    ) {}

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows): void {
            $this->importPengguna = ImportPengguna::query()->create([
                'admin_id' => $this->admin->id,
                'nama_file' => $this->fileName,
                'jumlah_data' => $rows->count(),
                'jumlah_berhasil' => 0,
                'jumlah_gagal' => 0,
                'status_import' => 'processing',
                'imported_at' => now(),
            ]);

            $seenEmails = [];
            $success = 0;
            $failed = 0;
            $imported = 0;

            foreach ($rows as $index => $row) {
                /** @var array<string, mixed> $rowArray */
                $rowArray = $row->toArray();
                $result = $this->validator->validate($rowArray, $seenEmails);
                $email = (string) ($result['data']['email'] ?? '');

                if ($email !== '') {
                    $seenEmails[] = $email;
                }

                if (! $result['valid']) {
                    $failed++;
                    $this->createDetail($index + 2, $rowArray, 'invalid', implode('; ', $result['errors']));

                    continue;
                }

                if ($this->persistUsers) {
                    User::query()->create([
                        'role_id' => $result['data']['role_id'],
                        'atasan_id' => $result['data']['atasan_id'],
                        'name' => $result['data']['name'],
                        'email' => $result['data']['email'],
                        'password' => Hash::make(Str::random(16)),
                        'jabatan' => $result['data']['jabatan'],
                        'divisi' => $result['data']['divisi'],
                        'status_akun' => $result['data']['status_akun'],
                    ]);

                    $imported++;
                    $this->createDetail($index + 2, $rowArray, 'imported', 'User berhasil diimport.');
                } else {
                    $this->createDetail($index + 2, $rowArray, 'valid', 'Row valid untuk import.');
                }

                $success++;
            }

            $this->summary = [
                'total' => $rows->count(),
                'valid' => $success,
                'invalid' => $failed,
                'imported' => $imported,
                'failed' => $failed,
            ];

            $this->importPengguna->update([
                'jumlah_data' => $rows->count(),
                'jumlah_berhasil' => $success,
                'jumlah_gagal' => $failed,
                'status_import' => 'completed',
                'pesan_error' => $failed > 0 ? "{$failed} row gagal divalidasi/import." : null,
            ]);

            if ($this->persistUsers) {
                app(ActivityHistoryService::class)->logUserImported($this->admin, $this->summary + [
                    'import_id' => $this->importPengguna->id,
                    'file_name' => $this->fileName,
                ]);
            }
        });
    }

    public function getImportPengguna(): ?ImportPengguna
    {
        return $this->importPengguna;
    }

    /**
     * @return array{total:int,valid:int,invalid:int,imported:int,failed:int}
     */
    public function getSummary(): array
    {
        return $this->summary;
    }

    /**
     * @param  array<string, mixed>  $rowData
     */
    private function createDetail(int $rowNumber, array $rowData, string $status, ?string $message = null): ImportPenggunaDetail
    {
        return ImportPenggunaDetail::query()->create([
            'import_pengguna_id' => $this->importPengguna?->id,
            'row_number' => $rowNumber,
            'row_data' => $rowData,
            'status' => $status,
            'message' => $message,
        ]);
    }
}
