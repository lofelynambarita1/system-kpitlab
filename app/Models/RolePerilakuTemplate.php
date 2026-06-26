<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RolePerilakuTemplate extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'role_perilaku_templates';

    protected $fillable = ['role_id', 'template_id', 'aktif', 'version', 'effective_from', 'effective_until'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'version' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MasterPerilakuTemplate::class, 'template_id');
    }
}
