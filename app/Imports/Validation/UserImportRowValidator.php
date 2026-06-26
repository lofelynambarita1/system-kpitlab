<?php

namespace App\Imports\Validation;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserImportRowValidator
{
    private const FINAL_ROLE_CODES = [
        'ROLE_ASSOCIATE',
        'ROLE_INTERMEDIATE',
        'ROLE_SENIOR',
        'ROLE_PRINCIPLE',
        'ROLE_LEAD',
        'ROLE_LEAD_HR',
        'ROLE_MANAGER',
        'ROLE_ADMIN',
    ];

    private const ROLES_REQUIRING_ATASAN = [
        'ROLE_ASSOCIATE',
        'ROLE_INTERMEDIATE',
        'ROLE_SENIOR',
        'ROLE_PRINCIPLE',
        'ROLE_LEAD',
        'ROLE_LEAD_HR',
    ];

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $seenEmails
     * @return array{valid:bool,errors:array<int,string>,data:array<string,mixed>}
     */
    public function validate(array $row, array $seenEmails = []): array
    {
        $data = $this->normalize($row);

        $validator = Validator::make($data, [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'jabatan' => ['required', 'string', 'max:100'],
            'divisi' => ['required', 'string', 'max:100'],
            'role_code' => ['required', 'string', Rule::in(self::FINAL_ROLE_CODES), Rule::exists('roles', 'code')],
            'atasan_email' => [
                Rule::requiredIf(fn (): bool => in_array($data['role_code'], self::ROLES_REQUIRING_ATASAN, true)),
                'nullable',
                'email',
                Rule::exists('users', 'email'),
            ],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $errors = $validator->errors()->all();

        if (in_array($data['email'], $seenEmails, true)) {
            $errors[] = 'Email duplikat di file import.';
        }

        $role = Role::query()->where('code', $data['role_code'])->first();
        $atasan = $data['atasan_email'] !== ''
            ? User::query()->where('email', $data['atasan_email'])->first()
            : null;

        if ($atasan instanceof User && $atasan->status_akun !== 'aktif') {
            $errors[] = 'User atasan harus berstatus aktif.';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'name' => $data['nama'],
                'email' => $data['email'],
                'jabatan' => $data['jabatan'],
                'divisi' => $data['divisi'],
                'role_id' => $role?->id,
                'role_code' => $data['role_code'],
                'atasan_id' => $atasan?->id,
                'atasan_email' => $data['atasan_email'],
                'status_akun' => $data['status_akun'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private function normalize(array $row): array
    {
        return [
            'nama' => $this->stringValue(Arr::get($row, 'nama')),
            'email' => strtolower($this->stringValue(Arr::get($row, 'email'))),
            'jabatan' => $this->stringValue(Arr::get($row, 'jabatan')),
            'divisi' => $this->stringValue(Arr::get($row, 'divisi')),
            'role_code' => strtoupper($this->stringValue(Arr::get($row, 'role_code'))),
            'atasan_email' => strtolower($this->stringValue(Arr::get($row, 'atasan_email'))),
            'status_akun' => strtolower($this->stringValue(Arr::get($row, 'status_akun'))),
        ];
    }

    private function stringValue(mixed $value): string
    {
        return trim((string) $value);
    }
}
