<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode klasifikasi arsip Lampiran II Permenhut 4/2026 (misalnya KEU.01.03).
 * Induk dan tingkat diturunkan dari segmen kode saat impor CSV.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_classifications', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('surat_classifications')->nullOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_classifications');
    }
};
