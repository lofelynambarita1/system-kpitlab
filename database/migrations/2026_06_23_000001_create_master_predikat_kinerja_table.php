<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_predikat_kinerja', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_predikat', 100);
            $table->decimal('nilai_min', 10, 4);
            $table->decimal('nilai_max', 10, 4);
            $table->string('warna', 30)->default('gray');
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['aktif', 'nilai_min', 'nilai_max']);
            $table->unique(['nama_predikat', 'version']);
        });

        Schema::table('master_perilaku', function (Blueprint $table): void {
            if (! Schema::hasColumn('master_perilaku', 'minimum_capaian')) {
                $table->text('minimum_capaian')->nullable()->after('minimum_capaian_keterangan');
            }

            if (! Schema::hasColumn('master_perilaku', 'version')) {
                $table->unsignedInteger('version')->default(1)->after('aktif');
            }
        });
    }

    public function down(): void
    {
        Schema::table('master_perilaku', function (Blueprint $table): void {
            if (Schema::hasColumn('master_perilaku', 'version')) {
                $table->dropColumn('version');
            }

            if (Schema::hasColumn('master_perilaku', 'minimum_capaian')) {
                $table->dropColumn('minimum_capaian');
            }
        });

        Schema::dropIfExists('master_predikat_kinerja');
    }
};
