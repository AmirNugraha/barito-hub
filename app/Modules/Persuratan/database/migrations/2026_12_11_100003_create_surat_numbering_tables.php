<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Format nomor, jenis naskah, dan counter. Urutan nomor terpisah per jenis
 * naskah dan direset tiap tahun: satu baris counter per (jenis, tahun) yang
 * dikunci SELECT ... FOR UPDATE saat nomor diterbitkan (ADR 0005).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_number_formats', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('pattern', 200);
            $table->string('reset_period', 20)->default('yearly');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('surat_document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->foreignId('format_id')->constrained('surat_number_formats')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('surat_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained('surat_document_types')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['document_type_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_counters');
        Schema::dropIfExists('surat_document_types');
        Schema::dropIfExists('surat_number_formats');
    }
};
