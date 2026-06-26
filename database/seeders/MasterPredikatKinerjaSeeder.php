<?php

namespace Database\Seeders;

use App\Models\MasterPredikatKinerja;
use Illuminate\Database\Seeder;

class MasterPredikatKinerjaSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama_predikat' => 'Kurang', 'nilai_min' => 0, 'nilai_max' => 3.7499, 'warna' => 'danger'],
            ['nama_predikat' => 'Cukup', 'nilai_min' => 3.75, 'nilai_max' => 4.9999, 'warna' => 'warning'],
            ['nama_predikat' => 'Baik', 'nilai_min' => 5.00, 'nilai_max' => 6.2499, 'warna' => 'success'],
            ['nama_predikat' => 'Baik Sekali', 'nilai_min' => 6.25, 'nilai_max' => 7.50, 'warna' => 'info'],
            ['nama_predikat' => 'Excellent', 'nilai_min' => 7.5001, 'nilai_max' => 999, 'warna' => 'primary'],
        ];

        foreach ($items as $item) {
            MasterPredikatKinerja::query()->updateOrCreate(
                ['nama_predikat' => $item['nama_predikat'], 'version' => 1],
                $item + ['aktif' => true, 'version' => 1]
            );
        }
    }
}
