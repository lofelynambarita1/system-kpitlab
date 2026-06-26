<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'group_actor',
        'alur_submit_kpi',
        'urutan_approval',
        'terlibat_penilaian',
    ];

    protected function casts(): array
    {
        return [
            'terlibat_penilaian' => 'boolean',
            'urutan_approval' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')->withTimestamps();
    }

    public function referensiKoefisien(): HasMany
    {
        return $this->hasMany(ReferensiKoefisien::class);
    }
}
