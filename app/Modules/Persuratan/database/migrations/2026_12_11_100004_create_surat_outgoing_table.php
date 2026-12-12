<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Register nomor surat keluar dan naskah lain. Hanya nomor dan metadata,
 * tanpa berkas surat (berkas dikelola di SRIKANDI). Baris tidak pernah
 * dihapus: nomor batal tetap tercatat beserta alasannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_outgoing', function (Blueprint $table) {
            $table->id();
            $table->string('full_number', 150)->unique();
            $table->unsignedInteger('sequence');
            $table->unsignedSmallInteger('year');
            $table->foreignId('document_type_id')->constrained('surat_document_types')->restrictOnDelete();
            $table->foreignId('format_id')->constrained('surat_number_formats')->restrictOnDelete();
            $table->foreignId('classification_id')->constrained('surat_classifications')->restrictOnDelete();
            // Seksi pengusul.
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->date('letter_date');
            $table->string('subject', 500);
            $table->string('recipient', 255);
            $table->string('signatory', 150);
            $table->string('channel', 20);
            $table->string('srikandi_ref', 100)->nullable();
            $table->string('status', 20)->default('terpakai');
            $table->string('cancel_reason', 500)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['document_type_id', 'year', 'sequence']);
            $table->index(['year', 'document_type_id']);
            $table->index(['unit_id', 'year']);
            $table->index(['status', 'year']);
            $table->index('letter_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_outgoing');
    }
};
