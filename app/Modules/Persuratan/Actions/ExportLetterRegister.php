<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Data\RegisterFilter;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Modules\Persuratan\Register\LetterRegisterQuery;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Files\XlsxWorkbook;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Ekspor register nomor surat ke XLSX sesuai saringan (AC09, S5). Dibuat
 * langsung (tanpa antrean) karena register kecil dan hosting tanpa worker
 * tetap; lihat ADR 0008.
 */
final class ExportLetterRegister
{
    public function __construct(
        private readonly LetterRegisterQuery $register,
        private readonly XlsxWorkbook $workbook,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return array{name: string, contents: string, rows: int}
     */
    public function __invoke(User $actor, RegisterFilter $filter): array
    {
        Gate::forUser($actor)->authorize('export', OutgoingLetter::class);

        $rows = [];

        foreach ($this->register->build($filter)->lazy(500) as $letter) {
            $rows[] = [
                $letter->full_number,
                $letter->letter_date->format('d-m-Y'),
                $letter->documentType->code.' - '.$letter->documentType->name,
                $letter->classification->code,
                $letter->unit->name,
                $letter->subject,
                $letter->recipient,
                $letter->signatory,
                $letter->channel->label(),
                (string) $letter->srikandi_ref,
                $letter->status->label(),
                (string) $letter->cancel_reason,
                $letter->operator->name,
            ];
        }

        $contents = $this->workbook->write([[
            'name' => __('persuratan.register.sheet'),
            'headings' => array_values(__('persuratan.register.columns')),
            'rows' => $rows,
        ]]);

        $this->events->record('surat.register.exported', 'persuratan', EventOutcome::Success, null, $actor, [
            'rows' => count($rows),
            'filters' => $filter->toMetadata(),
        ]);

        return [
            'name' => __('persuratan.register.file_name', ['date' => now()->format('Y-m-d')]).'.xlsx',
            'contents' => $contents,
            'rows' => count($rows),
        ];
    }
}
