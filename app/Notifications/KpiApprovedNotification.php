<?php

namespace App\Notifications;

use App\Models\Kpi;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KpiApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Kpi $kpi,
        private readonly string $reviewerRoleLabel,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $quarter = $this->kpi->period?->quarter;
        $year = $this->kpi->period?->year;

        return [
            'message' => sprintf(
                'Selamat Form KPI Pada Quarter %s anda telah di approve oleh %s',
                $quarter,
                $this->reviewerRoleLabel,
            ),
            'action' => 'approved',
            'kpi_id' => $this->kpi->id,
            'quarter' => $quarter,
            'year' => $year,
            'employee_name' => $this->kpi->employee?->name,
            'reviewer_role' => $this->reviewerRoleLabel,
        ];
    }
}
