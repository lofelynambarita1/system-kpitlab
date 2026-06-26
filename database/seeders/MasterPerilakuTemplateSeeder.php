<?php

namespace Database\Seeders;

use App\Models\MasterPerilakuTemplate;
use App\Models\MasterPerilakuTemplateItem;
use App\Models\Role;
use App\Models\RolePerilakuTemplate;
use Illuminate\Database\Seeder;

class MasterPerilakuTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $roleConfigs = [
            'ROLE_ASSOCIATE' => ['template' => 'Associate Aspek Perilaku', 'minimums' => ['Integritas' => 2], 'leadership' => false],
            'ROLE_INTERMEDIATE' => ['template' => 'Intermediate Aspek Perilaku', 'minimums' => ['Integritas' => 2], 'leadership' => false],
            'ROLE_SENIOR' => ['template' => 'Senior Aspek Perilaku', 'minimums' => ['Integritas' => 2], 'leadership' => false],
            'ROLE_PRINCIPLE' => ['template' => 'Principle Aspek Perilaku', 'minimums' => ['Integritas' => 2], 'leadership' => false],
            'ROLE_LEAD' => ['template' => 'Lead Aspek Perilaku', 'minimums' => ['Integritas' => 3, 'Pengambilan Keputusan' => 3, 'People Development' => 3, 'Strategic Leadership' => 3], 'leadership' => true],
            'ROLE_LEAD_HR' => ['template' => 'Lead HR Aspek Perilaku', 'minimums' => ['Integritas' => 3, 'Pengambilan Keputusan' => 3, 'People Development' => 3, 'Strategic Leadership' => 3], 'leadership' => true],
        ];

        foreach ($roleConfigs as $roleCode => $config) {
            $role = Role::query()->where('code', $roleCode)->first();

            if (! $role) {
                continue;
            }

            $template = MasterPerilakuTemplate::query()->updateOrCreate(
                ['nama_template' => $config['template'], 'version' => 1],
                [
                    'deskripsi' => "Template aspek perilaku khusus role {$role->name}.",
                    'aktif' => true,
                    'version' => 1,
                ]
            );

            $aspects = $this->baseAspects();
            if ($config['leadership']) {
                $aspects += $this->leadershipAspects();
            }

            $this->seedItems($template, $aspects, $config['minimums']);

            RolePerilakuTemplate::query()
                ->where('role_id', $role->id)
                ->where('template_id', '!=', $template->id)
                ->update(['aktif' => false]);

            RolePerilakuTemplate::query()->updateOrCreate(
                ['role_id' => $role->id, 'template_id' => $template->id, 'version' => 1],
                ['aktif' => true, 'version' => 1]
            );
        }
    }

    /** @return array<string, string> */
    private function baseAspects(): array
    {
        return [
            'Integritas' => 'Menjaga kejujuran, etika kerja, komitmen, dan kepatuhan pada aturan dalam setiap pekerjaan.',
            'Speed / Kecepatan Kerja' => 'Menyelesaikan pekerjaan secara cepat dengan prioritas yang jelas tanpa mengorbankan kualitas utama.',
            'Ketelitian Kerja' => 'Memastikan detail pekerjaan benar, lengkap, terdokumentasi, dan minim kesalahan berulang.',
            'Penyesuaian Diri' => 'Menyesuaikan cara kerja saat terjadi perubahan prioritas, proses, tim, atau kebutuhan pelanggan.',
            'Hasrat Berprestasi' => 'Menunjukkan dorongan mencapai target menantang, mencari perbaikan, dan mengevaluasi hasil kerja.',
            'Komunikasi Interpersonal' => 'Menyampaikan informasi secara jelas, mendengar aktif, dan menyesuaikan gaya komunikasi dengan lawan bicara.',
            'Pengelolaan Hubungan' => 'Membangun relasi kerja saling percaya dengan rekan, atasan, pelanggan, dan stakeholder terkait.',
            'Kerjasama' => 'Berkontribusi dalam tim, berbagi informasi, membantu rekan, dan mengutamakan tujuan bersama.',
            'Fokus Pada Kualitas' => 'Menghasilkan output sesuai standar, melakukan pengecekan, dan memperbaiki sumber masalah kualitas.',
            'Customer Centric' => 'Memahami kebutuhan pelanggan internal/eksternal dan memberikan solusi yang bernilai serta responsif.',
            'Inovasi' => 'Mengusulkan ide baru yang aplikatif, menguji pendekatan berbeda, dan mendorong perbaikan proses.',
            'Berpikir Analitis' => 'Mengurai masalah menggunakan data dan fakta untuk menemukan akar penyebab serta alternatif solusi.',
            'Berpikir Konseptual' => 'Melihat pola, hubungan antar isu, dan gambaran besar untuk menyusun pendekatan kerja yang tepat.',
            'Business Acumen' => 'Memahami dampak pekerjaan terhadap biaya, pendapatan, risiko, pelanggan, dan prioritas bisnis.',
        ];
    }

    /** @return array<string, string> */
    private function leadershipAspects(): array
    {
        return [
            'Pengambilan Keputusan' => 'Menganalisis pilihan, risiko, dan dampak bisnis untuk menetapkan keputusan tepat waktu.',
            'People Development' => 'Mengembangkan kapasitas anggota tim melalui coaching, feedback, delegasi, dan rencana pembelajaran.',
            'Strategic Leadership' => 'Mengarahkan tim pada prioritas strategis serta menyelaraskan inisiatif dengan tujuan perusahaan.',
        ];
    }

    /** @param array<string, string> $aspects @param array<string, int> $minimums */
    private function seedItems(MasterPerilakuTemplate $template, array $aspects, array $minimums): void
    {
        $order = 1;
        foreach ($aspects as $name => $definition) {
            $minimum = $minimums[$name] ?? 2;
            MasterPerilakuTemplateItem::query()->updateOrCreate(
                ['template_id' => $template->id, 'aspek_perilaku' => $name, 'version' => 1],
                [
                    'definisi' => $definition,
                    'minimum_capaian_indikator' => $minimum,
                    'minimum_capaian_keterangan' => "Minimum capaian {$name} pada {$template->nama_template} adalah level {$minimum}.",
                    'indikator_1' => "Level 1 {$name}: perilaku belum konsisten dan sering membutuhkan arahan langsung.",
                    'indikator_2' => "Level 2 {$name}: memenuhi standar dasar pada situasi rutin dengan supervisi wajar.",
                    'indikator_3' => "Level 3 {$name}: konsisten memenuhi ekspektasi dan mandiri pada sebagian besar situasi.",
                    'indikator_4' => "Level 4 {$name}: melampaui ekspektasi, proaktif, dan membantu meningkatkan cara kerja tim.",
                    'indikator_5' => "Level 5 {$name}: menjadi rujukan/teladan dan menciptakan dampak lintas tim atau stakeholder.",
                    'urutan' => $order++,
                    'aktif' => true,
                    'version' => 1,
                ]
            );
        }
    }
}
