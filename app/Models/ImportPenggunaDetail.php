<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportPenggunaDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'import_pengguna_id',
        'row_number',
        'row_data',
        'status',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'row_data' => 'array',
        ];
    }

    public function importPengguna(): BelongsTo
    {
        return $this->belongsTo(ImportPengguna::class);
    }
}
