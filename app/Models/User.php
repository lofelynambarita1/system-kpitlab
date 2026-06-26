<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'atasan_id',
        'name',
        'email',
        'password',
        'jabatan',
        'divisi',
        'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'deleted_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(User::class, 'atasan_id');
    }

    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class, 'employee_id');
    }

    public function assignedKpis(): HasMany
    {
        return $this->hasMany(Kpi::class, 'current_approver_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ReviewKpi::class, 'reviewer_id');
    }

    public function activityHistories(): HasMany
    {
        return $this->hasMany(ActivityHistory::class, 'actor_id');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(ImportPengguna::class, 'admin_id');
    }

    public function tokenSessions(): HasMany
    {
        return $this->hasMany(TokenSession::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status_akun === 'aktif';
    }

    public function hasRoleCode(string $roleCode): bool
    {
        return $this->role?->code === $roleCode;
    }

    /**
     * @param  array<int, string>  $roleCodes
     */
    public function hasAnyRoleCode(array $roleCodes): bool
    {
        return in_array($this->role?->code, $roleCodes, true);
    }

    public function hasPermissionTo(string $permissionCode): bool
    {
        if ($this->status_akun === 'aktif' && in_array($permissionCode, ['profile.view', 'profile.update_password'], true)) {
            return true;
        }

        if ($this->isAdmin()) {
            return in_array($permissionCode, self::adminPermissionCodes(), true);
        }

        return $this->role()
            ->whereHas('permissions', fn ($query) => $query->where('code', $permissionCode))
            ->exists();
    }

    /** @return array<int, string> */
    private static function adminPermissionCodes(): array
    {
        return [
            'dashboard.view',
            'profile.view',
            'profile.update_password',
            'management_user.view',
            'management_user.create',
            'management_user.update',
            'management_user.delete',
            'management_user.import',
            'role_user.manage',
            'data_master_kpi.viewAny',
            'data_master_kpi.view',
            'data_master_kpi.create',
            'data_master_kpi.update',
            'data_master_kpi.delete',
            'kpi.admin_override',
            'notification.view',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->hasRoleCode('ROLE_ADMIN');
    }
}

