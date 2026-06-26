<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KpiPerilaku extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kpi_perilaku';

    protected $fillable = [
        'kpi_id',
        'master_perilaku_id',
        'template_item_id',
        'score',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    public function masterPerilaku(): BelongsTo
    {
        return $this->belongsTo(MasterPerilaku::class);
    }

    public function templateItem(): BelongsTo
    {
        return $this->belongsTo(MasterPerilakuTemplateItem::class, 'template_item_id');
    }
}
