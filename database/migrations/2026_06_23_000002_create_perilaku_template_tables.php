<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_perilaku_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_template', 100)->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['aktif', 'effective_from', 'effective_until']);
        });

        Schema::create('master_perilaku_template_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('master_perilaku_templates')->cascadeOnDelete();
            $table->string('aspek_perilaku', 100);
            $table->text('definisi');
            $table->unsignedSmallInteger('minimum_capaian_indikator');
            $table->text('minimum_capaian_keterangan');
            $table->text('indikator_1');
            $table->text('indikator_2');
            $table->text('indikator_3');
            $table->text('indikator_4');
            $table->text('indikator_5');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['template_id', 'aspek_perilaku', 'version'], 'perilaku_template_item_unique_version');
            $table->index(['template_id', 'aktif', 'urutan']);
            $table->index(['aktif', 'effective_from', 'effective_until']);
        });

        Schema::create('role_perilaku_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('master_perilaku_templates')->cascadeOnDelete();
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['role_id', 'template_id', 'version'], 'role_perilaku_template_unique_version');
            $table->index(['role_id', 'aktif']);
            $table->index(['aktif', 'effective_from', 'effective_until']);
        });

        Schema::table('kpi_perilaku', function (Blueprint $table): void {
            $table->foreignId('template_item_id')->nullable()->after('master_perilaku_id')->constrained('master_perilaku_template_items')->restrictOnDelete();
            $table->index('template_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_perilaku', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('template_item_id');
        });

        Schema::dropIfExists('role_perilaku_templates');
        Schema::dropIfExists('master_perilaku_template_items');
        Schema::dropIfExists('master_perilaku_templates');
    }
};
