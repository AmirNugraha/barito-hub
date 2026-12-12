<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Barang (terutama perangkat elektronik). Pencatatan operasional, bukan
 * penatausahaan BMN resmi: kode barang dan NUP disimpan agar bisa dicocokkan
 * dengan aplikasi nasional. inventory_code (BMN-00042) dipakai label QR (ADR 0006).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bmn_items', function (Blueprint $table) {
            $table->id();
            // Diisi RegisterItem tepat setelah insert (BMN- + id 5 digit).
            $table->string('inventory_code', 20)->nullable()->unique();
            $table->foreignId('category_id')->constrained('bmn_categories')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('bmn_locations')->restrictOnDelete();
            // Seksi penanggung jawab.
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('asset_code', 30)->nullable();
            $table->unsignedInteger('nup')->nullable();
            $table->string('name', 150);
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->unsignedSmallInteger('acquisition_year')->nullable();
            $table->string('condition', 20)->default('baik');
            $table->string('status', 20)->default('tersedia');
            $table->foreignUuid('photo_file_id')->nullable()->constrained('stored_files')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['asset_code', 'nup']);
            $table->index(['status', 'condition']);
            $table->index(['unit_id', 'status']);
            $table->index('location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bmn_items');
    }
};
