<?php

namespace App\Shared\Database;

use App\Shared\Support\PublicId;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bantuan migrasi kolom public_id (ADR 0011): tambah kolom, isi record lama
 * dengan ULID baru, lalu jadikan wajib dan unik. Bisa di-rollback.
 */
final class PublicIdColumn
{
    public static function add(string $table): void
    {
        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->char('public_id', PublicId::LENGTH)->nullable()->after('id');
        });

        DB::table($table)
            ->whereNull('public_id')
            ->select('id')
            ->lazyById(500)
            ->each(function (object $row) use ($table): void {
                DB::table($table)->where('id', $row->id)->update(['public_id' => PublicId::generate()]);
            });

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->char('public_id', PublicId::LENGTH)->nullable(false)->change();
            $blueprint->unique('public_id');
        });
    }

    public static function drop(string $table): void
    {
        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            $blueprint->dropUnique($table.'_public_id_unique');
            $blueprint->dropColumn('public_id');
        });
    }
}
