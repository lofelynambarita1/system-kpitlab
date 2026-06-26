<?php

namespace Database\Seeders;

use App\Models\ReferensiKoefisien;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ReferensiKoefisienSeeder extends Seeder
{
    public function run(): void
    {
        $generalReferences = [
            ['kategori' => 'on_time_budget', 'pilihan' => 'Tidak Sesuai Ekspektasi', 'nilai_koefisien' => 0.500, 'deskripsi' => 'Koefisien On Time/Budget rendah'],
            ['kategori' => 'on_time_budget', 'pilihan' => 'Sesuai Ekspektasi', 'nilai_koefisien' => 1.000, 'deskripsi' => 'Koefisien On Time/Budget standar'],
            ['kategori' => 'on_time_budget', 'pilihan' => 'Melebihi Ekspektasi', 'nilai_koefisien' => 1.500, 'deskripsi' => 'Koefisien On Time/Budget tinggi'],
            ['kategori' => 'grade_project', 'pilihan' => 'Grade A', 'nilai_koefisien' => 1.250, 'deskripsi' => 'Koefisien Grade Project A'],
            ['kategori' => 'grade_project', 'pilihan' => 'Grade B', 'nilai_koefisien' => 1.125, 'deskripsi' => 'Koefisien Grade Project B'],
            ['kategori' => 'grade_project', 'pilihan' => 'Grade C', 'nilai_koefisien' => 1.000, 'deskripsi' => 'Koefisien Grade Project C'],
            ['kategori' => 'ci', 'pilihan' => 'CI Individu', 'nilai_koefisien' => 0.750, 'deskripsi' => 'Continuous Improvement individu'],
            ['kategori' => 'ci', 'pilihan' => 'CI Tim', 'nilai_koefisien' => 1.000, 'deskripsi' => 'Continuous Improvement tim'],
            ['kategori' => 'sd', 'pilihan' => 'Training Internal', 'nilai_koefisien' => 0.750, 'deskripsi' => 'Self Development training internal'],
            ['kategori' => 'sd', 'pilihan' => 'Sertifikasi', 'nilai_koefisien' => 1.500, 'deskripsi' => 'Self Development sertifikasi'],
            ['kategori' => 'hra', 'pilihan' => 'Peserta Kegiatan HR', 'nilai_koefisien' => 0.750, 'deskripsi' => 'HR Activity sebagai peserta'],
            ['kategori' => 'hra', 'pilihan' => 'Panitia Kegiatan HR', 'nilai_koefisien' => 1.000, 'deskripsi' => 'HR Activity sebagai panitia'],
        ];

        foreach ($generalReferences as $reference) {
            ReferensiKoefisien::query()->updateOrCreate(
                ['kategori' => $reference['kategori'], 'pilihan' => $reference['pilihan'], 'role_id' => null, 'version' => 1],
                $reference + ['role_id' => null, 'version' => 1, 'aktif' => true]
            );
        }

        $roleMultipliers = [
            'ROLE_ASSOCIATE' => 1.000,
            'ROLE_INTERMEDIATE' => 1.200,
            'ROLE_SENIOR' => 1.400,
            'ROLE_PRINCIPLE' => 1.600,
            'ROLE_LEAD' => 1.600,
            'ROLE_LEAD_HR' => 1.600,
            'ROLE_MANAGER' => 1.800,
        ];

        foreach ($roleMultipliers as $roleCode => $value) {
            $role = Role::query()->where('code', $roleCode)->first();

            if (! $role) {
                continue;
            }

            ReferensiKoefisien::query()->updateOrCreate(
                ['kategori' => 'koefisien_role', 'pilihan' => $role->name, 'role_id' => $role->id, 'version' => 1],
                ['nilai_koefisien' => $value, 'deskripsi' => "Koefisien role {$role->name}", 'aktif' => true]
            );

            foreach (['Grade A' => 1.250, 'Grade B' => 1.125, 'Grade C' => 1.000] as $grade => $gradeValue) {
                ReferensiKoefisien::query()->updateOrCreate(
                    ['kategori' => 'grade_project', 'pilihan' => $grade, 'role_id' => $role->id, 'version' => 1],
                    ['nilai_koefisien' => $gradeValue, 'deskripsi' => "{$grade} untuk {$role->name}", 'aktif' => true]
                );
            }
        }
    }
}
