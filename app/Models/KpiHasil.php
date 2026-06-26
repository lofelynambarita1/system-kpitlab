<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiHasil extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kpi_hasil';

    protected $fillable = [
        'kpi_id',
        'jenis_subform',
        'on_time_budget_ref_id',
        'grade_project_ref_id',
        'jenis_kegiatan_ref_id',
        'jenis_kegiatan',
        'kegiatan',
        'indikator',
        'koefisien',
        'jumlah_koefisien',
        'mandays',
        'total_mandays_penugasan',
        'point',
    ];

    protected function casts(): array
    {
        return [
            'koefisien' => 'decimal:3',
            'jumlah_koefisien' => 'decimal:3',
            'mandays' => 'integer',
            'total_mandays_penugasan' => 'decimal:3',
            'point' => 'decimal:3',
            'deleted_at' => 'datetime',
        ];
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    public function onTimeBudgetRef(): BelongsTo
    {
        return $this->belongsTo(ReferensiKoefisien::class, 'on_time_budget_ref_id');
    }

    public function gradeProjectRef(): BelongsTo
    {
        return $this->belongsTo(ReferensiKoefisien::class, 'grade_project_ref_id');
    }

    public function jenisKegiatanRef(): BelongsTo
    {
        return $this->belongsTo(ReferensiKoefisien::class, 'jenis_kegiatan_ref_id');
    }
}
