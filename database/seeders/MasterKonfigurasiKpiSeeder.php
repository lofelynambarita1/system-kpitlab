<?php

namespace Database\Seeders;

use App\Models\MasterKonfigurasiKpi;
use Illuminate\Database\Seeder;

class MasterKonfigurasiKpiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode' => 'hari_kerja_tahunan',
                'nama' => 'Hari Kerja Tahunan',
                'nilai' => 240,
                'tipe_nilai' => 'number',
                'deskripsi' => 'Jumlah hari kerja tahunan dasar sebelum dikurangi cuti.',
            ],
            [
                'kode' => 'bobot_final_kinerja_hasil',
                'nama' => 'Bobot Final Kinerja Hasil',
                'nilai' => 70,
                'tipe_nilai' => 'percentage',
                'deskripsi' => 'Bobot final komponen kinerja hasil dalam persen.',
            ],
            [
                'kode' => 'bobot_final_perilaku',
                'nama' => 'Bobot Final Perilaku',
                'nilai' => 30,
                'tipe_nilai' => 'percentage',
                'deskripsi' => 'Bobot final komponen perilaku dalam persen.',
            ],
            [
                'kode' => 'persentase_kenaikan_grade',
                'nama' => 'Persentase Kenaikan Grade',
                'nilai' => 20,
                'tipe_nilai' => 'percentage',
                'deskripsi' => 'Persentase kenaikan koefisien per level grade dari Associate sebagai grade dasar.',
            ],
        ];

        foreach ($items as $item) {
            MasterKonfigurasiKpi::query()->updateOrCreate(
                ['kode' => $item['kode'], 'version' => 1],
                $item + ['aktif' => true, 'effective_from' => null, 'effective_until' => null]
            );
        }
    }
}
