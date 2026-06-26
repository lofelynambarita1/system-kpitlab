<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPerilakuTemplateItem extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_perilaku_template_items';

    protected $fillable = [
        'template_id', 'aspek_perilaku', 'definisi', 'minimum_capaian_indikator',
        'minimum_capaian_keterangan', 'indikator_1', 'indikator_2', 'indikator_3',
        'indikator_4', 'indikator_5', 'urutan', 'aktif', 'version', 'effective_from', 'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'minimum_capaian_indikator' => 'integer',
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'version' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MasterPerilakuTemplate::class, 'template_id');
    }

    public function kpiPerilaku(): HasMany
    {
        return $this->hasMany(KpiPerilaku::class, 'template_item_id');
    }

    public function indicatorForScore(int $score): ?string
    {
        return $this->{'indikator_' . $score} ?? null;
    }
}
