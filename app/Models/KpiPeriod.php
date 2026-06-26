<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiPeriod extends Model
{
    use HasFactory, LogsMasterDataChanges;

    protected $fillable = [
        'year',
        'quarter',
        'start_date',
        'end_date',
        'auto_submit_deadline',
        'is_active',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'auto_submit_deadline' => 'date',
            'is_active' => 'boolean',
            'is_closed' => 'boolean',
        ];
    }

    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class);
    }
}
