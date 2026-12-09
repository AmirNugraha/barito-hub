<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap harian app_events (disimpan permanen). Baris mentah app_events
 * dibersihkan setelah masa simpan, rekap ini tetap ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_stats_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('event_type', 100);
            $table->string('module', 30);
            $table->string('outcome', 10);
            $table->unsignedInteger('total');
            $table->unsignedInteger('unique_actors');

            $table->unique(['date', 'event_type', 'module', 'outcome']);
            $table->index(['event_type', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_stats_daily');
    }
};
