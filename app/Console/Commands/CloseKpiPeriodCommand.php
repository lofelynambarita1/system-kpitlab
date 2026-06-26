<?php

namespace App\Console\Commands;

use App\Models\KpiPeriod;
use App\Services\Kpi\KpiPeriodService;
use Illuminate\Console\Command;
use Throwable;

class CloseKpiPeriodCommand extends Command
{
    protected $signature = 'kpi:close-period {--dry-run : Tampilkan periode kandidat tanpa menutup periode}';

    protected $description = 'Menutup periode KPI yang sudah melewati deadline dan seluruh approval selesai.';

    public function handle(KpiPeriodService $periodService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $success = 0;
        $failed = 0;
        $skipped = 0;

        $query = $periodService->closablePeriodsQuery();
        $total = (clone $query)->count();

        $this->info('Memeriksa periode KPI yang dapat ditutup.');
        $this->info("Total kandidat periode: {$total}.");

        $query->chunkById(50, function ($periods) use ($periodService, $dryRun, &$success, &$failed, &$skipped): void {
            /** @var KpiPeriod $period */
            foreach ($periods as $period) {
                $evaluation = $periodService->evaluateClosure($period);
                $label = "{$period->quarter} {$period->year}";

                if (! $evaluation['can_close']) {
                    $skipped++;
                    $this->warn("Periode {$label} belum bisa ditutup: {$evaluation['reason']} Draft: {$evaluation['draft_count']}, Submitted: {$evaluation['submitted_count']}, Need Revision: {$evaluation['need_revision_count']}.");

                    continue;
                }

                if ($dryRun) {
                    $success++;
                    $this->line("[DRY RUN] Periode {$label} dapat ditutup.");

                    continue;
                }

                try {
                    $periodService->close($period);
                    $success++;
                    $this->info("Periode {$label} berhasil ditutup.");
                } catch (Throwable $exception) {
                    $failed++;
                    $this->warn("Periode {$label} gagal ditutup: {$exception->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info('Ringkasan Close KPI Period');
        $this->table(
            ['Total Kandidat', 'Berhasil/Dapat Ditutup', 'Gagal', 'Dilewati'],
            [[$total, $success, $failed, $skipped]],
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
