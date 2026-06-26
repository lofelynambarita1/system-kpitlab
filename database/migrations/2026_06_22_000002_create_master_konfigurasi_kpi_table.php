<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_konfigurasi_kpi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 80);
            $table->string('nama', 150);
            $table->decimal('nilai', 12, 3);
            $table->string('tipe_nilai', 30)->default('number');
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kode', 'version'], 'master_konfigurasi_kpi_kode_version_unique');
            $table->index(['kode', 'aktif']);
            $table->index(['effective_from', 'effective_until']);
        });

        DB::statement('ALTER TABLE master_konfigurasi_kpi ADD CONSTRAINT master_konfigurasi_kpi_nilai_check CHECK (nilai >= 0)');
        DB::statement('ALTER TABLE master_konfigurasi_kpi ADD CONSTRAINT master_konfigurasi_kpi_effective_check CHECK (effective_until IS NULL OR effective_from IS NULL OR effective_from <= effective_until)');
    }

    public function down(): void
    {
        Schema::dropIfExists('master_konfigurasi_kpi');
    }
};
