<?php

namespace Database\Seeders;

use App\Models\MasterPerilaku;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterPerilakuSeeder extends Seeder
{
    public function run(): void
    {
        $aspects = [
            'Integritas',
            'Disiplin',
            'Tanggung Jawab',
            'Kerja Sama',
            'Komunikasi',
            'Orientasi Pelanggan',
            'Inisiatif',
            'Adaptabilitas',
            'Problem Solving',
            'Kepemimpinan',
            'Orientasi Hasil',
            'Pembelajaran Berkelanjutan',
            'Kreativitas dan Inovasi',
            'Profesionalisme',
        ];

        foreach ($aspects as $index => $name) {
            MasterPerilaku::query()->updateOrCreate(
                ['code' => Str::upper(Str::slug($name, '_'))],
                [
                    'aspek_perilaku' => $name,
                    'definisi' => "Definisi aspek perilaku {$name}.",
                    'minimum_capaian_indikator' => 2,
                    'minimum_capaian_keterangan' => "Minimum capaian aspek {$name} berada pada level 2.",
                    'minimum_capaian' => "Minimum capaian aspek {$name} berada pada level 2.",
                    'indikator_1' => "Level 1 {$name}: perlu pengembangan signifikan.",
                    'indikator_2' => "Level 2 {$name}: memenuhi minimum capaian.",
                    'indikator_3' => "Level 3 {$name}: konsisten sesuai ekspektasi.",
                    'indikator_4' => "Level 4 {$name}: melebihi ekspektasi.",
                    'indikator_5' => "Level 5 {$name}: menjadi teladan bagi orang lain.",
                    'aktif' => true,
                    'version' => 1,
                ]
            );
        }
    }
}
