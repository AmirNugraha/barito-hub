<?php

namespace App\Modules\Persuratan\Register;

use App\Modules\Persuratan\Data\RegisterFilter;
use App\Modules\Persuratan\Models\OutgoingLetter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kueri register nomor surat dengan saringan jenis naskah, jalur, seksi,
 * tahun, dan status. Dipakai tabel panel dan ekspor XLSX agar isinya sama.
 */
final class LetterRegisterQuery
{
    /**
     * @return Builder<OutgoingLetter>
     */
    public function build(RegisterFilter $filter): Builder
    {
        return $this->apply(OutgoingLetter::query(), $filter)
            ->with(['documentType', 'classification', 'unit', 'operator'])
            ->orderByDesc('year')
            ->orderBy('document_type_id')
            ->orderByDesc('sequence');
    }

    /**
     * @param  Builder<OutgoingLetter>  $query
     * @return Builder<OutgoingLetter>
     */
    public function apply(Builder $query, RegisterFilter $filter): Builder
    {
        return $query
            ->when($filter->documentTypeId !== null, fn (Builder $q) => $q->where('document_type_id', $filter->documentTypeId))
            ->when($filter->channel !== null, fn (Builder $q) => $q->where('channel', $filter->channel))
            ->when($filter->unitId !== null, fn (Builder $q) => $q->where('unit_id', $filter->unitId))
            ->when($filter->year !== null, fn (Builder $q) => $q->where('year', $filter->year))
            ->when($filter->status !== null, fn (Builder $q) => $q->where('status', $filter->status));
    }
}
