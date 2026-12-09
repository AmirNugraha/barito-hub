<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metadata berkas unggahan. Isi berkas ada di disk privat (bukan di public/)
 * dengan nama UUID; unduhan selalu lewat /berkas/{id} yang memeriksa hak akses.
 * Kolom sinkronisasi Google Drive ditunda ke Tahap 5 (ADR 0004).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stored_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('category', 40);
            $table->string('classification', 10);
            $table->string('disk', 40);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->string('extension', 10);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            // Tanpa FK: metadata berkas tetap utuh walau pengguna dihapus.
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->nullableMorphs('fileable');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'created_at']);
            $table->index('owner_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
