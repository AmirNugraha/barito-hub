<?php

use App\Shared\Database\PublicIdColumn;
use Illuminate\Database\Migrations\Migration;

/**
 * Pengenal publik (ULID) untuk URL panel dan tautan unduh (ADR 0011).
 * Record lama diisi ULID baru; ID angka tetap menjadi kunci utama.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['services', 'announcements', 'monthly_reports'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            PublicIdColumn::add($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            PublicIdColumn::drop($table);
        }
    }
};
