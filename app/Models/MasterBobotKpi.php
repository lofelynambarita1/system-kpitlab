<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterBobotKpi extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_bobot_kpi';

    protected $fillable = [
        'kode',
        'nama',
        'persentase',
        'aktif',
        'version',
        'effective_from',
        'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'persentase' => 'decimal:2',
            'aktif' => 'boolean',
            'version' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'deleted_at' => 'datetime',
        ];
    }
}
