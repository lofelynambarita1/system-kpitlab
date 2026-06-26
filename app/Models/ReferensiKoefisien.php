<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReferensiKoefisien extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'referensi_koefisien';

    protected $fillable = [
        'role_id',
        'kategori',
        'pilihan',
        'nilai_koefisien',
        'deskripsi',
        'version',
        'aktif',
        'effective_from',
        'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'nilai_koefisien' => 'decimal:3',
            'version' => 'integer',
            'aktif' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ReferensiKoefisien $referensiKoefisien): void {
            if ($referensiKoefisien->kategori !== 'koefisien_role') {
                $referensiKoefisien->role_id = null;

                return;
            }

            if (! $referensiKoefisien->aktif || ! $referensiKoefisien->role_id) {
                return;
            }

            $hasDuplicateActiveRoleCoefficient = self::query()
                ->where('kategori', 'koefisien_role')
                ->where('role_id', $referensiKoefisien->role_id)
                ->where('aktif', true)
                ->when($referensiKoefisien->exists, fn ($query) => $query->whereKeyNot($referensiKoefisien->getKey()))
                ->exists();

            if ($hasDuplicateActiveRoleCoefficient) {
                throw ValidationException::withMessages([
                    'role_id' => 'Setiap role hanya boleh memiliki satu koefisien role aktif.',
                ]);
            }
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function kpiHasilOnTimeBudget(): HasMany
    {
        return $this->hasMany(KpiHasil::class, 'on_time_budget_ref_id');
    }

    public function kpiHasilGradeProject(): HasMany
    {
        return $this->hasMany(KpiHasil::class, 'grade_project_ref_id');
    }

    public function kpiHasilJenisKegiatan(): HasMany
    {
        return $this->hasMany(KpiHasil::class, 'jenis_kegiatan_ref_id');
    }
}
