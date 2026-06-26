<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterKonfigurasiKpi extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_konfigurasi_kpi';

    protected $fillable = [
        'kode',
        'nama',
        'nilai',
        'tipe_nilai',
        'aktif',
        'version',
        'effective_from',
        'effective_until',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:3',
            'aktif' => 'boolean',
            'version' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'deleted_at' => 'datetime',
        ];
    }
}
