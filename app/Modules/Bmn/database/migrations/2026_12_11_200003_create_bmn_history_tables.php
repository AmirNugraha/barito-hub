<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat lokasi, peminjaman, dan perbaikan. Baris riwayat tidak dihapus.
 *
 * open_item_id adalah kolom generated yang berisi item_id selama pinjaman atau
 * perbaikan masih terbuka (null setelahnya). Indeks uniknya menjamin satu
 * barang paling banyak punya satu pinjaman terbuka dan satu perbaikan terbuka,
 * walau ada permintaan bersamaan (ADR 0006).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bmn_location_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('bmn_items')->cascadeOnDelete();
            // Null = penempatan pertama saat barang didaftarkan.
            $table->foreignId('from_location_id')->nullable()->constrained('bmn_locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->constrained('bmn_locations')->restrictOnDelete();
            $table->timestamp('moved_at');
            $table->foreignId('moved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['item_id', 'moved_at']);
        });

        Schema::create('bmn_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('bmn_items')->restrictOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->restrictOnDelete();
            $table->string('purpose', 255);
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->string('condition_out', 20);
            $table->string('condition_in', 20)->nullable();
            $table->foreignId('handled_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('returned_handled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('open_item_id')->nullable()
                ->storedAs('CASE WHEN returned_at IS NULL THEN item_id END');
            $table->timestamps();

            $table->unique('open_item_id');
            $table->index(['item_id', 'borrowed_at']);
            $table->index(['borrower_id', 'borrowed_at']);
            $table->index(['returned_at', 'due_at']);
        });

        Schema::create('bmn_repairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('bmn_items')->restrictOnDelete();
            $table->timestamp('reported_at');
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->string('problem', 1000);
            $table->string('action_taken', 1000)->nullable();
            $table->string('technician_or_vendor', 150)->nullable();
            $table->decimal('cost', 14, 2)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('status', 30)->default('dilaporkan');
            $table->unsignedBigInteger('open_item_id')->nullable()
                ->storedAs("CASE WHEN status IN ('dilaporkan', 'dikerjakan') THEN item_id END");
            $table->timestamps();

            $table->unique('open_item_id');
            $table->index(['item_id', 'reported_at']);
            $table->index(['status', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bmn_repairs');
        Schema::dropIfExists('bmn_loans');
        Schema::dropIfExists('bmn_location_histories');
    }
};
