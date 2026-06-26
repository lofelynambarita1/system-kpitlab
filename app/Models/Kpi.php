<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kpi extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'kpi_period_id',
        'current_approver_id',
        'status',
        'total_cuti',
        'hari_kerja_efektif',
        'target_point_minimal',
        'total_nilai',
        'predikat',
        'submitted_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'total_cuti' => 'integer',
            'hari_kerja_efektif' => 'integer',
            'target_point_minimal' => 'decimal:2',
            'total_nilai' => 'decimal:4',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'kpi_period_id');
    }

    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(KpiHasil::class);
    }

    public function perilaku(): HasMany
    {
        return $this->hasMany(KpiPerilaku::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ReviewKpi::class);
    }

    public function activityHistories(): HasMany
    {
        return $this->hasMany(ActivityHistory::class);
    }
}
