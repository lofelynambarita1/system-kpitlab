<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportPengguna extends Model
{
    use HasFactory;

    protected $table = 'import_pengguna';

    protected $fillable = [
        'admin_id',
        'nama_file',
        'jumlah_data',
        'jumlah_berhasil',
        'jumlah_gagal',
        'status_import',
        'pesan_error',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_data' => 'integer',
            'jumlah_berhasil' => 'integer',
            'jumlah_gagal' => 'integer',
            'imported_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ImportPenggunaDetail::class);
    }
}
