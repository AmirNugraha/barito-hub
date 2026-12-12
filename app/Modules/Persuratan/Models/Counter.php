<?php

namespace App\Modules\Persuratan\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Nomor terakhir per (jenis naskah, tahun). Hanya diubah IssueLetterNumber
 * di dalam transaksi dengan baris terkunci.
 *
 * @property int $id
 * @property int $document_type_id
 * @property int $year
 * @property int $last_number
 */
#[Table('surat_counters')]
#[Fillable(['document_type_id', 'year', 'last_number'])]
class Counter extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['year' => 'integer', 'last_number' => 'integer'];
    }
}
