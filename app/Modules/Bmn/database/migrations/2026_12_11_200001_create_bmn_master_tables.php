<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data induk BMN: kategori barang dan lokasi (gedung dan ruang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bmn_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bmn_locations', function (Blueprint $table) {
            $table->id();
            $table->string('building', 100);
            $table->string('room', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['building', 'room']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bmn_locations');
        Schema::dropIfExists('bmn_categories');
    }
};
