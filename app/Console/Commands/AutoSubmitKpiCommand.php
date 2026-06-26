<?php

namespace App\Console\Commands;

use App\Models\Kpi;
use App\Models\User;
use App\Services\History\ActivityHistoryService;
use App\Services\Kpi\KpiApprovalService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class AutoSubmitKpiCommand extends Command
{
    protected $signature = 'kpi:auto-submit {--dry-run : Tampilkan kandidat tanpa submit}';

    protected $description = 'Auto submit KPI draft atau need revision yang sudah melewati deadline quarter.';

    public function handle(KpiApprovalService $approvalService, ActivityHistoryService $historyService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $today = today();
        $success = 0;
        $failed = 0;
        $skipped = 0;

        $query = Kpi::query()
            ->with(['employee.role', 'employee.atasan.role', 'period'])
            ->whereIn('status', ['draft', 'need_revision'])
            ->whereHas('period', fn (Builder $query): Builder => $query
                ->whereDate('auto_submit_deadline', '<=', $today)
                ->where('is_closed', false));

        $total = (clone $query)->count();

        $this->info("Menjalankan auto-submit KPI untuk deadline <= {$today->toDateString()}.");
        $this->info("Total kandidat: {$total}.");

        if ($dryRun) {
            $query->chunkById(100, function ($kpis): void {
                foreach ($kpis as $kpi) {
                    $this->line("[DRY RUN] KPI #{$kpi->id} - employee #{$kpi->employee_id} - {$kpi->period?->quarter} {$kpi->period?->year}");
                }
            });

            return self::SUCCESS;
        }

        $systemActor = $this->resolveSystemActor();

        if (! $systemActor) {
            $this->warn('System actor ROLE_MANAGER aktif tidak ditemukan. TODO: buat system user khusus untuk scheduler. Auto-submit tetap memakai employee sebagai actor history fallback.');
        }

        $query->chunkById(50, function ($kpis) use ($approvalService, $historyService, $systemActor, &$success, &$failed, &$skipped): void {
            foreach ($kpis as $kpi) {
                try {
                    if (! $kpi->employee instanceof User || $kpi->employee->status_akun !== 'aktif') {
                        $skipped++;
                        $this->warn("KPI #{$kpi->id} dilewati: employee tidak ditemukan atau tidak aktif.");

                        continue;
                    }

                    $submittedKpi = $approvalService->submit($kpi, $kpi->employee);
                    $historyService->logKpiAutoSubmitted($systemActor ?? $kpi->employee, $submittedKpi);

                    $success++;
                    $this->info("KPI #{$kpi->id} berhasil auto-submit.");
                } catch (Throwable $exception) {
                    $failed++;
                    $this->warn("KPI #{$kpi->id} gagal auto-submit: {$exception->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info('Ringkasan Auto Submit KPI');
        $this->table(
            ['Total Kandidat', 'Berhasil', 'Gagal', 'Dilewati'],
            [[$total, $success, $failed, $skipped]],
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function resolveSystemActor(): ?User
    {
        return User::query()
            ->where('status_akun', 'aktif')
            ->whereHas('role', fn (Builder $query): Builder => $query->where('code', 'ROLE_MANAGER'))
            ->orderBy('id')
            ->first();
    }
}
