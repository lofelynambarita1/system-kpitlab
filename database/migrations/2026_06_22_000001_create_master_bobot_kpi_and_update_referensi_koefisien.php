<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_bobot_kpi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50);
            $table->string('nama', 100);
            $table->decimal('persentase', 5, 2);
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kode', 'version'], 'master_bobot_kpi_kode_version_unique');
            $table->index(['kode', 'aktif']);
            $table->index(['effective_from', 'effective_until']);
        });

        Schema::table('referensi_koefisien', function (Blueprint $table) {
            $table->date('effective_from')->nullable()->after('aktif');
            $table->date('effective_until')->nullable()->after('effective_from');
            $table->index(['effective_from', 'effective_until']);
        });

        DB::statement('ALTER TABLE master_bobot_kpi ADD CONSTRAINT master_bobot_kpi_persentase_check CHECK (persentase >= 0 AND persentase <= 100)');
        DB::statement('ALTER TABLE master_bobot_kpi ADD CONSTRAINT master_bobot_kpi_effective_check CHECK (effective_until IS NULL OR effective_from IS NULL OR effective_from <= effective_until)');
        DB::statement('ALTER TABLE referensi_koefisien ADD CONSTRAINT referensi_koefisien_effective_check CHECK (effective_until IS NULL OR effective_from IS NULL OR effective_from <= effective_until)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE referensi_koefisien DROP CONSTRAINT IF EXISTS referensi_koefisien_effective_check');

        Schema::table('referensi_koefisien', function (Blueprint $table) {
            $table->dropIndex(['effective_from', 'effective_until']);
            $table->dropColumn(['effective_from', 'effective_until']);
        });

        Schema::dropIfExists('master_bobot_kpi');
    }
};
