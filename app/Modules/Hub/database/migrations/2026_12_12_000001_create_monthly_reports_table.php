<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan bulanan per seksi (S8a, AC18): satu baris per bulan dan cakupan
 * (rekap balai atau satu unit). scope_key ("all" atau "unit-{id}") menjamin
 * keunikan, karena unit_id NULL tidak dihitung unik oleh MySQL. Berkas XLSX
 * dicatat di stored_files dengan klasifikasi terbatas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->date('period');
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->string('scope_key', 30);
            $table->foreignUuid('stored_file_id')->constrained('stored_files')->restrictOnDelete();
            $table->timestamp('generated_at');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['period', 'scope_key']);
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};
