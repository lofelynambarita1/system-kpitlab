<?php

namespace App\Notifications;

use App\Models\Kpi;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KpiPendingApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Kpi $kpi,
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
                'Form KPI atas nama %s menunggu persetujuan Anda',
                $this->kpi->employee?->name,
            ),
            'action' => 'pending_approval',
            'kpi_id' => $this->kpi->id,
            'quarter' => $quarter,
            'year' => $year,
            'employee_name' => $this->kpi->employee?->name,
        ];
    }
}
