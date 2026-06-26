<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPerilaku extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_perilaku';

    protected $fillable = [
        'code',
        'aspek_perilaku',
        'definisi',
        'minimum_capaian_indikator',
        'minimum_capaian_keterangan',
        'minimum_capaian',
        'indikator_1',
        'indikator_2',
        'indikator_3',
        'indikator_4',
        'indikator_5',
        'aktif',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'minimum_capaian_indikator' => 'integer',
            'aktif' => 'boolean',
            'version' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function kpiPerilaku(): HasMany
    {
        return $this->hasMany(KpiPerilaku::class);
    }
}
