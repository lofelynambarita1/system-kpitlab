<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kpi_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('quarter', 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->date('auto_submit_deadline');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['year', 'quarter']);
            $table->index(['is_active', 'is_closed']);
            $table->index('auto_submit_deadline');
        });

        Schema::create('master_perilaku', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('aspek_perilaku', 100)->unique();
            $table->text('definisi');
            $table->unsignedSmallInteger('minimum_capaian_indikator');
            $table->text('minimum_capaian_keterangan');
            $table->text('indikator_1');
            $table->text('indikator_2');
            $table->text('indikator_3');
            $table->text('indikator_4');
            $table->text('indikator_5');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('referensi_koefisien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->string('kategori', 50);
            $table->text('pilihan');
            $table->decimal('nilai_koefisien', 10, 3);
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kategori', 'aktif']);
            $table->index('role_id');
            $table->unique(['kategori', 'pilihan', 'role_id', 'version'], 'referensi_koefisien_unique_version');
        });

        Schema::create('kpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kpi_period_id')->constrained('kpi_periods')->restrictOnDelete();
            $table->foreignId('current_approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft');
            $table->unsignedSmallInteger('total_cuti')->default(0);
            $table->unsignedSmallInteger('hari_kerja_efektif')->default(240);
            $table->decimal('target_point_minimal', 10, 2)->default(0);
            $table->decimal('total_nilai', 10, 4)->nullable();
            $table->string('predikat', 30)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['employee_id', 'kpi_period_id']);
            $table->index(['kpi_period_id', 'status']);
            $table->index('current_approver_id');
            $table->index(['employee_id', 'status']);
        });

        Schema::create('kpi_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_id')->constrained('kpis')->cascadeOnDelete();
            $table->string('jenis_subform', 20);
            $table->foreignId('on_time_budget_ref_id')->nullable()->constrained('referensi_koefisien')->nullOnDelete();
            $table->foreignId('grade_project_ref_id')->nullable()->constrained('referensi_koefisien')->nullOnDelete();
            $table->foreignId('jenis_kegiatan_ref_id')->nullable()->constrained('referensi_koefisien')->nullOnDelete();
            $table->text('jenis_kegiatan')->nullable();
            $table->text('kegiatan');
            $table->text('indikator')->nullable();
            $table->decimal('koefisien', 10, 3)->nullable();
            $table->decimal('jumlah_koefisien', 10, 3)->nullable();
            $table->unsignedInteger('mandays');
            $table->decimal('total_mandays_penugasan', 10, 3)->nullable();
            $table->decimal('point', 10, 3)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('kpi_id');
            $table->index('jenis_subform');
            $table->index('on_time_budget_ref_id');
            $table->index('grade_project_ref_id');
            $table->index('jenis_kegiatan_ref_id');
        });

        Schema::create('kpi_perilaku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_id')->constrained('kpis')->cascadeOnDelete();
            $table->foreignId('master_perilaku_id')->constrained('master_perilaku')->restrictOnDelete();
            $table->unsignedSmallInteger('score');
            $table->text('deskripsi');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kpi_id', 'master_perilaku_id']);
        });

        Schema::create('review_kpi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_id')->constrained('kpis')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('review_level', 30);
            $table->text('komentar')->nullable();
            $table->string('keputusan', 20);
            $table->timestamp('review_date')->useCurrent();
            $table->timestamps();

            $table->index('kpi_id');
            $table->index('reviewer_id');
            $table->index('review_level');
            $table->index('review_date');
        });

        Schema::create('activity_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kpi_id')->nullable()->constrained('kpis')->nullOnDelete();
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('action', 100);
            $table->text('description')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->uuid('request_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('actor_id');
            $table->index('kpi_id');
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });

        Schema::create('import_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('nama_file', 255);
            $table->unsignedInteger('jumlah_data')->default(0);
            $table->unsignedInteger('jumlah_berhasil')->default(0);
            $table->unsignedInteger('jumlah_gagal')->default(0);
            $table->string('status_import', 30)->default('pending');
            $table->text('pesan_error')->nullable();
            $table->timestamp('imported_at')->useCurrent();
            $table->timestamps();

            $table->index('admin_id');
            $table->index('status_import');
        });

        Schema::create('import_pengguna_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_pengguna_id')->constrained('import_pengguna')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->jsonb('row_data')->nullable();
            $table->string('status', 30);
            $table->text('message')->nullable();
            $table->timestamps();

            $table->unique(['import_pengguna_id', 'row_number']);
            $table->index(['import_pengguna_id', 'status']);
        });

        Schema::create('token_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 255)->unique();
            $table->string('refresh_token_hash', 255)->nullable()->unique();
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('expired_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('expired_at');
        });

        $this->addCheckConstraints();
    }

    private function addCheckConstraints(): void
    {
        DB::statement("ALTER TABLE kpi_periods ADD CONSTRAINT kpi_periods_quarter_check CHECK (quarter IN ('Q1', 'Q2', 'Q3', 'Q4'))");
        DB::statement('ALTER TABLE kpi_periods ADD CONSTRAINT kpi_periods_date_check CHECK (start_date <= end_date AND auto_submit_deadline >= end_date)');

        DB::statement("ALTER TABLE kpis ADD CONSTRAINT kpis_status_check CHECK (status IN ('draft', 'submitted', 'need_revision', 'approved'))");
        DB::statement('ALTER TABLE kpis ADD CONSTRAINT kpis_total_cuti_check CHECK (total_cuti BETWEEN 0 AND 12)');
        DB::statement('ALTER TABLE kpis ADD CONSTRAINT kpis_hari_kerja_efektif_check CHECK (hari_kerja_efektif >= 0)');
        DB::statement('ALTER TABLE kpis ADD CONSTRAINT kpis_target_point_minimal_check CHECK (target_point_minimal >= 0)');
        DB::statement('ALTER TABLE kpis ADD CONSTRAINT kpis_total_nilai_check CHECK (total_nilai IS NULL OR total_nilai >= 0)');
        DB::statement("ALTER TABLE kpis ADD CONSTRAINT kpis_predikat_check CHECK (predikat IS NULL OR predikat IN ('Excellent', 'Baik Sekali', 'Baik', 'Cukup', 'Kurang'))");

        DB::statement("ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_jenis_subform_check CHECK (jenis_subform IN ('jobdesc', 'ci', 'sd', 'hra'))");
        DB::statement('ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_mandays_check CHECK (mandays > 0)');
        DB::statement('ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_koefisien_check CHECK (koefisien IS NULL OR koefisien >= 0)');
        DB::statement('ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_jumlah_koefisien_check CHECK (jumlah_koefisien IS NULL OR jumlah_koefisien >= 0)');
        DB::statement('ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_total_mandays_check CHECK (total_mandays_penugasan IS NULL OR total_mandays_penugasan >= 0)');
        DB::statement('ALTER TABLE kpi_hasil ADD CONSTRAINT kpi_hasil_point_check CHECK (point IS NULL OR point >= 0)');

        DB::statement('ALTER TABLE master_perilaku ADD CONSTRAINT master_perilaku_min_check CHECK (minimum_capaian_indikator BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE kpi_perilaku ADD CONSTRAINT kpi_perilaku_score_check CHECK (score BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE review_kpi ADD CONSTRAINT review_kpi_level_check CHECK (review_level IN ('lead', 'lead_hr', 'manager'))");
        DB::statement("ALTER TABLE review_kpi ADD CONSTRAINT review_kpi_keputusan_check CHECK (keputusan IN ('approved', 'rejected'))");
        DB::statement('ALTER TABLE referensi_koefisien ADD CONSTRAINT referensi_koefisien_nilai_check CHECK (nilai_koefisien >= 0)');
        DB::statement("ALTER TABLE import_pengguna ADD CONSTRAINT import_pengguna_status_check CHECK (status_import IN ('pending', 'processing', 'completed', 'failed'))");
        DB::statement('ALTER TABLE import_pengguna ADD CONSTRAINT import_pengguna_jumlah_check CHECK (jumlah_data >= 0 AND jumlah_berhasil >= 0 AND jumlah_gagal >= 0 AND (jumlah_berhasil + jumlah_gagal) <= jumlah_data)');
        DB::statement("ALTER TABLE token_sessions ADD CONSTRAINT token_sessions_status_check CHECK (status IN ('aktif', 'expired', 'revoked'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('token_sessions');
        Schema::dropIfExists('import_pengguna_details');
        Schema::dropIfExists('import_pengguna');
        Schema::dropIfExists('activity_histories');
        Schema::dropIfExists('review_kpi');
        Schema::dropIfExists('kpi_perilaku');
        Schema::dropIfExists('kpi_hasil');
        Schema::dropIfExists('kpis');
        Schema::dropIfExists('referensi_koefisien');
        Schema::dropIfExists('master_perilaku');
        Schema::dropIfExists('kpi_periods');
    }
};
