<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku catatan rekap harian: hari mana yang sudah direkap per jenis rekap.
 * Pembersihan log mentah hanya menghapus hari yang sudah tercatat di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_rollups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->date('date');
            $table->unsignedInteger('rows')->default(0);
            $table->timestamp('completed_at');

            $table->unique(['name', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_rollups');
    }
};
