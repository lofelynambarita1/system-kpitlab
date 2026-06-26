<?php

namespace App\Models;

use App\Models\Concerns\LogsMasterDataChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterPerilakuTemplate extends Model
{
    use HasFactory, LogsMasterDataChanges, SoftDeletes;

    protected $table = 'master_perilaku_templates';

    protected $fillable = ['nama_template', 'deskripsi', 'aktif', 'version', 'effective_from', 'effective_until'];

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

    public function items(): HasMany
    {
        return $this->hasMany(MasterPerilakuTemplateItem::class, 'template_id')->orderBy('urutan');
    }

    public function roleMappings(): HasMany
    {
        return $this->hasMany(RolePerilakuTemplate::class, 'template_id');
    }
}
