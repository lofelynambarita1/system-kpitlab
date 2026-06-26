<?php

namespace App\Exports;

use App\Models\Kpi;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KpiExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        private readonly array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Kpi::query()
            ->with(['employee.role', 'period', 'currentApprover'])
            ->when($this->filters['year'] ?? null, fn (Builder $query, int | string $year): Builder => $query
                ->whereHas('period', fn (Builder $query): Builder => $query->where('year', $year)))
            ->when($this->filters['quarter'] ?? null, fn (Builder $query, string $quarter): Builder => $query
                ->whereHas('period', fn (Builder $query): Builder => $query->where('quarter', $quarter)))
            ->when($this->filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($this->filters['employee_id'] ?? null, fn (Builder $query, int | string $employeeId): Builder => $query->where('employee_id', $employeeId))
            ->when($this->filters['role_id'] ?? null, fn (Builder $query, int | string $roleId): Builder => $query
                ->whereHas('employee', fn (Builder $query): Builder => $query->where('role_id', $roleId)))
            ->when($this->filters['divisi'] ?? null, fn (Builder $query, string $divisi): Builder => $query
                ->whereHas('employee', fn (Builder $query): Builder => $query->whereRaw('LOWER(divisi) = ?', [strtolower($divisi)])))
            ->orderByDesc('id');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Employee Name',
            'Email',
            'Role',
            'Divisi',
            'Jabatan',
            'Tahun',
            'Quarter',
            'Status KPI',
            'Total Cuti',
            'Hari Kerja Efektif',
            'Target Point Minimal',
            'Total Nilai',
            'Predikat',
            'Submitted At',
            'Approved At',
            'Current Approver',
        ];
    }

    /**
     * @param  Kpi  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        return [
            $row->employee?->name,
            $row->employee?->email,
            $row->employee?->role?->name,
            $row->employee?->divisi,
            $row->employee?->jabatan,
            $row->period?->year,
            $row->period?->quarter,
            $row->status,
            $row->total_cuti,
            $row->hari_kerja_efektif,
            $row->target_point_minimal,
            $row->total_nilai,
            $row->predikat,
            $row->submitted_at?->format('Y-m-d H:i:s'),
            $row->approved_at?->format('Y-m-d H:i:s'),
            $row->currentApprover?->name,
        ];
    }
}
