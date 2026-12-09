<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap harian click_logs (disimpan permanen). unit_id diambil dari unit
 * pengguna saat direkap agar laporan per seksi tetap ada setelah log mentah
 * dibersihkan (ADR 0004). Tanpa FK, sama seperti click_logs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('click_stats_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('application_id');
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('source', 20);
            $table->string('result', 20);
            $table->unsignedInteger('total');

            // Bukan unik: unit_id bisa NULL. Rekap satu hari selalu dihapus lalu ditulis ulang.
            $table->index(['date', 'service_id']);
            $table->index(['date', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('click_stats_daily');
    }
};
