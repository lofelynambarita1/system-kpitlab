<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE kpi_perilaku ALTER COLUMN master_perilaku_id DROP NOT NULL');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kpi_perilaku MODIFY master_perilaku_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE kpi_perilaku ALTER COLUMN master_perilaku_id SET NOT NULL');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kpi_perilaku MODIFY master_perilaku_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
