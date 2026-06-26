<?php

namespace App\Services\Kpi;

use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\MasterPerilakuTemplateItem;
use App\Models\RolePerilakuTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PerilakuTemplateService
{
    /** @return Collection<int, MasterPerilakuTemplateItem> */
    public function activeItemsForKpi(Kpi $kpi): Collection
    {
        $kpi->loadMissing('employee.role', 'period');
        $roleId = $kpi->employee?->role_id;

        if (! $roleId) {
            throw new InvalidArgumentException('Role employee tidak valid untuk template perilaku.');
        }

        return $this->activeItemsForRole((int) $roleId, $this->effectiveDate($kpi));
    }

    /** @return Collection<int, MasterPerilakuTemplateItem> */
    public function activeItemsForUser(User $user, ?string $effectiveDate = null): Collection
    {
        if (! $user->role_id) {
            return collect();
        }

        return $this->activeItemsForRole((int) $user->role_id, $effectiveDate ?? now()->toDateString());
    }

    /** @return Collection<int, MasterPerilakuTemplateItem> */
    public function activeItemsForRole(int $roleId, string $effectiveDate): Collection
    {
        $mapping = RolePerilakuTemplate::query()
            ->with('template')
            ->where('role_id', $roleId)
            ->where('aktif', true)
            ->whereHas('template', fn (Builder $query) => $query->where('aktif', true))
            ->where(function (Builder $query) use ($effectiveDate): void {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
            })
            ->where(function (Builder $query) use ($effectiveDate): void {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
            })
            ->orderByDesc('version')
            ->first();

        if (! $mapping) {
            throw new InvalidArgumentException('Mapping Role ke Template Perilaku aktif belum tersedia.');
        }

        return MasterPerilakuTemplateItem::query()
            ->where('template_id', $mapping->template_id)
            ->where('aktif', true)
            ->where(function (Builder $query) use ($effectiveDate): void {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
            })
            ->where(function (Builder $query) use ($effectiveDate): void {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
            })
            ->orderBy('urutan')
            ->orderByDesc('version')
            ->get()
            ->unique('aspek_perilaku')
            ->values();
    }

    public function effectiveDate(Kpi $kpi): string
    {
        $kpi->loadMissing('period');
        $period = $kpi->period;

        if ($period instanceof KpiPeriod && $period->end_date !== null) {
            return $period->end_date->toDateString();
        }

        return now()->toDateString();
    }
}
