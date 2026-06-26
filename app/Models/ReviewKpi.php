<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewKpi extends Model
{
    use HasFactory;

    protected $table = 'review_kpi';

    protected $fillable = [
        'kpi_id',
        'reviewer_id',
        'review_level',
        'komentar',
        'keputusan',
        'review_date',
    ];

    protected function casts(): array
    {
        return [
            'review_date' => 'datetime',
        ];
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
