<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPredikatKinerja extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_predikat_kinerja';

    protected $fillable = [
        'nama_predikat',
        'nilai_min',
        'nilai_max',
        'warna',
        'aktif',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'nilai_min' => 'decimal:4',
            'nilai_max' => 'decimal:4',
            'aktif' => 'boolean',
            'version' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }
}
