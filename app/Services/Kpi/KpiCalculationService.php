<?php

namespace App\Services\Kpi;

use App\Models\Kpi;
use App\Models\KpiHasil;
use App\Models\KpiPeriod;
use App\Models\MasterBobotKpi;
use App\Models\MasterKonfigurasiKpi;
use App\Models\MasterPredikatKinerja;
use App\Models\ReferensiKoefisien;
use InvalidArgumentException;

class KpiCalculationService
{
    public function __construct(
        private readonly PerilakuTemplateService $perilakuTemplateService,
    ) {}

    public function maxPerilakuScore(): int
    {
        return 5;
    }

    /**
     * @return array{total_cuti:int,hari_kerja_efektif:int}
     */
    public function calculateCuti(Kpi $kpi): array
    {
        $totalCuti = (int) ($kpi->total_cuti ?? 0);

        if ($totalCuti < 0 || $totalCuti > 12) {
            throw new InvalidArgumentException('Total cuti harus berada pada rentang 0 sampai 12.');
        }

        $hariKerjaTahunan = (int) $this->getConfigurationValue($kpi, 'hari_kerja_tahunan');

        return [
            'total_cuti' => $totalCuti,
            'hari_kerja_efektif' => $hariKerjaTahunan - $totalCuti,
        ];
    }

    /**
     * @return array{koefisien_role:float,target_jobdesk:float,target_self_development:float,target_hr_activity:float,target_ci:float,target_point_minimal:float}
     */
    public function calculateTargetPoints(Kpi $kpi): array
    {
        $cuti = $this->calculateCuti($kpi);
        $hariKerjaEfektif = $cuti['hari_kerja_efektif'];
        $koefisienRole = $this->getRoleCoefficient($kpi);

        $weights = $this->getKpiWeights($kpi);

        $targetJobdesk = $this->roundMath($weights['jobdesc'] * $hariKerjaEfektif * $koefisienRole);
        $targetSelfDevelopment = $this->roundMath($weights['sd'] * $hariKerjaEfektif * $koefisienRole);
        $targetHrActivity = $this->roundMath($weights['hra'] * $hariKerjaEfektif);
        $targetCi = $this->roundMath($weights['ci'] * $hariKerjaEfektif * $koefisienRole);

        return [
            'koefisien_role' => $koefisienRole,
            'target_jobdesk' => $targetJobdesk,
            'target_self_development' => $targetSelfDevelopment,
            'target_hr_activity' => $targetHrActivity,
            'target_ci' => $targetCi,
            'target_point_minimal' => $targetJobdesk + $targetSelfDevelopment + $targetHrActivity + $targetCi,
        ];
    }

    /**
     * @return array{total_mandays_jobdesc:float,total_point_ci:float,total_point_sd:float,total_point_hra:float,total_point_hasil:float,rows:int}
     */
    public function calculateHasil(Kpi $kpi): array
    {
        $kpi->loadMissing([
            'hasil.onTimeBudgetRef',
            'hasil.gradeProjectRef',
            'hasil.jenisKegiatanRef',
        ]);

        if ($kpi->hasil->isEmpty()) {
            throw new InvalidArgumentException('KPI Hasil wajib memiliki minimal satu row.');
        }

        $totalMandaysJobdesc = 0.0;
        $totalPointCi = 0.0;
        $totalPointSd = 0.0;
        $totalPointHra = 0.0;

        /** @var KpiHasil $hasil */
        foreach ($kpi->hasil as $hasil) {
            $mandays = (int) $hasil->mandays;

            if ($mandays <= 0) {
                throw new InvalidArgumentException('Mandays KPI Hasil harus lebih besar dari 0.');
            }

            if ($hasil->jenis_subform === 'jobdesc') {
                if (! $hasil->onTimeBudgetRef instanceof ReferensiKoefisien || ! $hasil->gradeProjectRef instanceof ReferensiKoefisien) {
                    throw new InvalidArgumentException('KPI Jobdesc wajib memilih referensi On Time/Budget dan Grade Project.');
                }

                $onTimeBudgetCoefficient = $this->getCurrentReferenceCoefficient($kpi, 'on_time_budget', $hasil->onTimeBudgetRef);
                $gradeProjectCoefficient = $this->getCurrentReferenceCoefficient($kpi, 'grade_project', $hasil->gradeProjectRef);
                $jumlahKoefisien = $onTimeBudgetCoefficient + $gradeProjectCoefficient;
                $totalMandaysPenugasan = ($mandays * $jumlahKoefisien) / 2;

                $hasil->forceFill([
                    'koefisien' => $jumlahKoefisien,
                    'jumlah_koefisien' => $jumlahKoefisien,
                    'total_mandays_penugasan' => $totalMandaysPenugasan,
                    'point' => $totalMandaysPenugasan,
                ]);

                $totalMandaysJobdesc += $totalMandaysPenugasan;
            } elseif (in_array($hasil->jenis_subform, ['ci', 'sd', 'hra'], true)) {
                if (! $hasil->jenisKegiatanRef instanceof ReferensiKoefisien) {
                    throw new InvalidArgumentException('KPI CI/SD/HRA wajib memilih referensi jenis kegiatan.');
                }

                $coefficient = $this->getCurrentReferenceCoefficient($kpi, $hasil->jenis_subform, $hasil->jenisKegiatanRef);
                $point = $coefficient * $mandays;

                $hasil->forceFill([
                    'jenis_kegiatan' => $hasil->jenisKegiatanRef->pilihan,
                    'koefisien' => $coefficient,
                    'jumlah_koefisien' => null,
                    'total_mandays_penugasan' => null,
                    'point' => $point,
                ]);

                match ($hasil->jenis_subform) {
                    'ci' => $totalPointCi += $point,
                    'sd' => $totalPointSd += $point,
                    'hra' => $totalPointHra += $point,
                    default => null,
                };
            }

            if ($hasil->isDirty()) {
                $hasil->save();
            }
        }

        return [
            'total_mandays_jobdesc' => $totalMandaysJobdesc,
            'total_point_ci' => $totalPointCi,
            'total_point_sd' => $totalPointSd,
            'total_point_hra' => $totalPointHra,
            'total_point_hasil' => $totalMandaysJobdesc + $totalPointCi + $totalPointSd + $totalPointHra,
            'rows' => $kpi->hasil->count(),
        ];
    }

    /**
     * @return array{jumlah_aspek:int,rata_rata_perilaku:float,final_score_perilaku:float}
     */
    public function calculatePerilaku(Kpi $kpi): array
    {
        $kpi->loadMissing('perilaku.templateItem', 'perilaku.masterPerilaku', 'employee.role', 'period');

        $requiredItems = $this->perilakuTemplateService->activeItemsForKpi($kpi);
        $requiredIds = $requiredItems->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values();
        $submitted = $kpi->perilaku->filter(fn ($perilaku): bool => $perilaku->template_item_id !== null);
        $submittedIds = $submitted->pluck('template_item_id')->map(fn ($id): int => (int) $id)->sort()->values();

        if ($submittedIds->all() !== $requiredIds->all()) {
            throw new InvalidArgumentException('KPI Perilaku wajib mengisi seluruh aspek aktif sesuai template role employee. Wajib: ' . $requiredIds->count() . ' aspek.');
        }

        $itemById = $requiredItems->keyBy('id');
        $nilaiAspek = $submitted->map(function ($perilaku) use ($itemById): float {
            $score = (int) $perilaku->score;

            if ($score < 1 || $score > $this->maxPerilakuScore()) {
                throw new InvalidArgumentException('Score perilaku harus berada pada rentang 1 sampai 5.');
            }

            $item = $itemById->get((int) $perilaku->template_item_id);
            $minimum = (int) ($item?->minimum_capaian_indikator ?? 0);

            if ($minimum < 1) {
                throw new InvalidArgumentException('Minimum capaian indikator perilaku tidak valid.');
            }

            return $score / $minimum;
        });

        $average = (float) $nilaiAspek->avg();

        return [
            'jumlah_aspek' => $nilaiAspek->count(),
            'rata_rata_perilaku' => $average,
            'final_score_perilaku' => $average,
        ];
    }

    /**
     * @return array{final_score_kinerja_hasil:float,final_score_perilaku:float,final_score_kpi:float,predikat:string,components:array<string,mixed>}
     */
    public function calculateFinalScore(Kpi $kpi): array
    {
        $targetPoints = $this->calculateTargetPoints($kpi);
        $hasil = $this->calculateHasil($kpi);
        $perilaku = $this->calculatePerilaku($kpi);

        $targetPointMinimal = (float) $targetPoints['target_point_minimal'];
        $nilaiKinerjaHasil = $targetPointMinimal > 0
            ? (float) $hasil['total_point_hasil'] / $targetPointMinimal
            : 0.0;

        $finalWeights = $this->getFinalScoreWeights($kpi);
        $bobotFinalKinerjaHasil = $finalWeights['kinerja_hasil'];
        $bobotFinalPerilaku = $finalWeights['perilaku'];

        $finalScoreKinerjaHasil = $bobotFinalKinerjaHasil * 5 * $nilaiKinerjaHasil;
        $finalScorePerilaku = $bobotFinalPerilaku * (float) $perilaku['rata_rata_perilaku'];
        $finalScoreKpi = $finalScoreKinerjaHasil + $finalScorePerilaku;

        return [
            'final_score_kinerja_hasil' => $finalScoreKinerjaHasil,
            'final_score_perilaku' => $finalScorePerilaku,
            'final_score_kpi' => $finalScoreKpi,
            'predikat' => $this->determinePredikat($finalScoreKpi),
            'components' => [
                'target_points' => $targetPoints,
                'hasil' => $hasil,
                'perilaku' => $perilaku,
                'nilai_kinerja_hasil' => $nilaiKinerjaHasil,
                'bobot_final_kinerja_hasil' => $bobotFinalKinerjaHasil,
                'bobot_final_perilaku' => $bobotFinalPerilaku,
            ],
        ];
    }

    public function recalculate(Kpi $kpi): Kpi
    {
        $cuti = $this->calculateCuti($kpi);
        $targetPoints = $this->calculateTargetPoints($kpi);
        $finalScore = $this->calculateFinalScore($kpi);

        $kpi->forceFill([
            'total_cuti' => $cuti['total_cuti'],
            'hari_kerja_efektif' => $cuti['hari_kerja_efektif'],
            'target_point_minimal' => $targetPoints['target_point_minimal'],
            'total_nilai' => $finalScore['final_score_kpi'],
            'predikat' => $finalScore['predikat'],
        ])->save();

        return $kpi->refresh();
    }

    private function getConfigurationValue(Kpi $kpi, string $code): float
    {
        $effectiveDate = $this->effectiveDate($kpi);
        $value = MasterKonfigurasiKpi::query()
            ->where('kode', $code)
            ->where('aktif', true)
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
            })
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
            })
            ->orderByDesc('version')
            ->value('nilai');

        if ($value === null) {
            throw new InvalidArgumentException("Master Konfigurasi KPI aktif untuk kode {$code} belum tersedia.");
        }

        return (float) $value;
    }

    /**
     * @return array{kinerja_hasil:float,perilaku:float}
     */
    private function getFinalScoreWeights(Kpi $kpi): array
    {
        $kinerjaHasil = $this->getConfigurationValue($kpi, 'bobot_final_kinerja_hasil');
        $perilaku = $this->getConfigurationValue($kpi, 'bobot_final_perilaku');
        $total = $kinerjaHasil + $perilaku;

        if (abs($total - 100.0) > 0.001) {
            throw new InvalidArgumentException("Total Master Konfigurasi KPI aktif untuk bobot final harus 100%. Saat ini {$total}%.");
        }

        return [
            'kinerja_hasil' => $kinerjaHasil / 100,
            'perilaku' => $perilaku / 100,
        ];
    }

    /**
     * @return array{jobdesc:float,sd:float,hra:float,ci:float}
     */
    private function getKpiWeights(Kpi $kpi): array
    {
        $effectiveDate = $this->effectiveDate($kpi);
        $weights = [];

        foreach (['jobdesc', 'sd', 'hra', 'ci'] as $code) {
            $percentage = MasterBobotKpi::query()
                ->where('kode', $code)
                ->where('aktif', true)
                ->where(function ($query) use ($effectiveDate) {
                    $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
                })
                ->where(function ($query) use ($effectiveDate) {
                    $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
                })
                ->orderByDesc('version')
                ->value('persentase');

            if ($percentage === null) {
                throw new InvalidArgumentException("Master Bobot KPI aktif untuk kode {$code} belum tersedia.");
            }

            $weights[$code] = (float) $percentage;
        }

        $total = array_sum($weights);

        if (abs($total - 100.0) > 0.001) {
            throw new InvalidArgumentException("Total Master Bobot KPI aktif harus 100%. Saat ini {$total}%.");
        }

        return array_map(fn (float $percentage): float => $percentage / 100, $weights);
    }

    private function getCurrentReferenceCoefficient(Kpi $kpi, string $category, ?ReferensiKoefisien $reference, float $fallback = 0.0): float
    {
        if (! $reference instanceof ReferensiKoefisien) {
            return $fallback;
        }

        $effectiveDate = $this->effectiveDate($kpi);
        $value = ReferensiKoefisien::query()
            ->where('kategori', $category)
            ->where('pilihan', $reference->pilihan)
            ->where('role_id', $reference->role_id)
            ->where('aktif', true)
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
            })
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
            })
            ->orderByDesc('version')
            ->value('nilai_koefisien');

        return $value !== null ? (float) $value : (float) $reference->nilai_koefisien;
    }

    private function getRoleCoefficient(Kpi $kpi): float
    {
        $kpi->loadMissing('employee.role');

        $roleId = $kpi->employee?->role_id;
        $roleCode = $kpi->employee?->role?->code;

        if (! $roleId || ! $roleCode) {
            throw new InvalidArgumentException('Role employee tidak valid untuk perhitungan koefisien KPI.');
        }

        $effectiveDate = $this->effectiveDate($kpi);
        $coefficient = ReferensiKoefisien::query()
            ->where('kategori', 'koefisien_role')
            ->where('role_id', $roleId)
            ->where('aktif', true)
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_from')->orWhere('effective_from', '<=', $effectiveDate);
            })
            ->where(function ($query) use ($effectiveDate) {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $effectiveDate);
            })
            ->orderByDesc('version')
            ->value('nilai_koefisien');

        if ($coefficient !== null) {
            return (float) $coefficient;
        }

        $gradeLevel = match ($roleCode) {
            'ROLE_ASSOCIATE' => 0,
            'ROLE_INTERMEDIATE' => 1,
            'ROLE_SENIOR' => 2,
            'ROLE_PRINCIPLE', 'ROLE_LEAD', 'ROLE_LEAD_HR' => 3,
            default => throw new InvalidArgumentException('Role employee tidak valid untuk perhitungan koefisien KPI.'),
        };

        $increasePercentage = $this->getConfigurationValue($kpi, 'persentase_kenaikan_grade');

        return 1 + ($gradeLevel * ($increasePercentage / 100));
    }

    private function effectiveDate(Kpi $kpi): string
    {
        $kpi->loadMissing('period');
        $period = $kpi->period;

        if ($period instanceof KpiPeriod && $period->end_date !== null) {
            return $period->end_date->toDateString();
        }

        return now()->toDateString();
    }

    private function roundMath(float $value): float
    {
        return (float) round($value, 0, PHP_ROUND_HALF_UP);
    }

    private function determinePredikat(float $score): string
    {
        $predikat = MasterPredikatKinerja::query()
            ->where('aktif', true)
            ->where('nilai_min', '<=', $score)
            ->where('nilai_max', '>=', $score)
            ->orderByDesc('version')
            ->orderByDesc('nilai_min')
            ->value('nama_predikat');

        if ($predikat === null) {
            throw new InvalidArgumentException('Master Predikat Kinerja aktif untuk nilai KPI ini belum tersedia.');
        }

        return (string) $predikat;
    }
}
