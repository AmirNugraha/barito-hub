<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pustaka template surat: kategori, template, dan versi berkasnya. Versi
 * disimpan di tabel sendiri agar riwayat tidak hilang saat template diganti;
 * pegawai hanya melihat versi yang ditunjuk current_version_id (ADR 0005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_template_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('surat_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('surat_template_categories')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            // Diisi setelah versi pertama diunggah; foreign key ditambah setelah tabel versi ada.
            $table->unsignedBigInteger('current_version_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_active']);
        });

        Schema::create('surat_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('surat_templates')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->foreignUuid('file_id')->constrained('stored_files')->restrictOnDelete();
            $table->string('notes', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['template_id', 'version']);
        });

        Schema::table('surat_templates', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('surat_template_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('surat_templates', function (Blueprint $table) {
            $table->dropForeign(['current_version_id']);
        });

        Schema::dropIfExists('surat_template_versions');
        Schema::dropIfExists('surat_templates');
        Schema::dropIfExists('surat_template_categories');
    }
};
