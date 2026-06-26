<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification as BaseDatabaseNotification;

class DatabaseNotification extends BaseDatabaseNotification
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'type',
        'notifiable_type',
        'notifiable_id',
        'data',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function getQuarterAttribute(): ?string
    {
        return isset($this->data['quarter']) ? (string) $this->data['quarter'] : null;
    }

    public function getYearAttribute(): ?string
    {
        return isset($this->data['year']) ? (string) $this->data['year'] : null;
    }

    public function getMessageAttribute(): ?string
    {
        return $this->data['message'] ?? null;
    }

    public function getActionTypeAttribute(): ?string
    {
        return $this->data['action'] ?? null;
    }

    public function getEmployeeNameAttribute(): ?string
    {
        return $this->data['employee_name'] ?? null;
    }

    public function getReviewerRoleAttribute(): ?string
    {
        return $this->data['reviewer_role'] ?? null;
    }

    public function getKpiDescriptionAttribute(): string
    {
        if (! isset($this->data['quarter'], $this->data['year'])) {
            return '-';
        }

        return "Q{$this->data['quarter']} {$this->data['year']}";
    }
}
