<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Data\IssueNumberData;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\Counter;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Modules\Persuratan\Numbering\LetterNumberFormatter;
use App\Modules\Persuratan\Numbering\NumberParts;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menerbitkan nomor surat keluar berikutnya (AC09).
 *
 * Urutan per (jenis naskah, tahun surat). Baris counter dikunci dengan
 * SELECT ... FOR UPDATE, sehingga operator yang menekan bersamaan menunggu
 * giliran dan tidak pernah mendapat nomor yang sama. Baris counter tahun baru
 * dibuat lebih dulu di luar transaksi (INSERT IGNORE), agar transaksi hanya
 * mengunci baris yang sudah ada dan tidak saling deadlock saat pergantian tahun.
 */
final class IssueLetterNumber
{
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly LetterNumberFormatter $formatter,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, IssueNumberData $data): OutgoingLetter
    {
        Gate::forUser($operator)->authorize('issue', OutgoingLetter::class);

        $type = DocumentType::query()->with('format')->where('is_active', true)->find($data->documentTypeId);
        $classification = Classification::query()->where('is_active', true)->find($data->classificationId);
        $unit = Unit::query()->where('is_active', true)->find($data->unitId);

        if ($type === null || ! $type->format->is_active) {
            throw ValidationException::withMessages(['document_type_id' => __('persuratan.errors.type_inactive')]);
        }

        if ($classification === null || $unit === null) {
            throw ValidationException::withMessages([$classification === null ? 'classification_id' : 'unit_id' => __('persuratan.errors.reference_inactive')]);
        }

        $year = $data->letterDate->year;
        $this->ensureCounter($type->id, $year);

        $letter = DB::transaction(function () use ($operator, $data, $type, $classification, $unit, $year): OutgoingLetter {
            /** @var Counter $counter */
            $counter = Counter::query()
                ->where('document_type_id', $type->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence = $counter->last_number + 1;
            $fullNumber = $this->formatter->format($type->format->pattern, new NumberParts(
                sequence: $sequence,
                documentTypeCode: $type->code,
                classificationCode: $classification->code,
                unitCode: $unit->code,
                letterDate: $data->letterDate,
            ));

            $counter->update(['last_number' => $sequence]);

            return OutgoingLetter::query()->create([
                'full_number' => $fullNumber,
                'sequence' => $sequence,
                'year' => $year,
                'document_type_id' => $type->id,
                'format_id' => $type->format_id,
                'classification_id' => $classification->id,
                'unit_id' => $unit->id,
                'operator_id' => $operator->id,
                'letter_date' => $data->letterDate->toDateString(),
                'subject' => $data->subject,
                'recipient' => $data->recipient,
                'signatory' => $data->signatory,
                'channel' => $data->channel,
                'srikandi_ref' => $data->srikandiRef,
                'status' => LetterStatus::Used,
            ]);
        }, self::ATTEMPTS);

        // Tanpa perihal dan tujuan: app_events hanya menyimpan data penelusuran.
        $this->events->record('surat.number.issued', 'persuratan', EventOutcome::Success, $letter, $operator, [
            'full_number' => $letter->full_number,
            'document_type' => $type->code,
            'channel' => $data->channel->value,
            'unit_id' => $unit->id,
            'classification' => $classification->code,
        ]);

        return $letter;
    }

    /**
     * Membuat baris counter (jenis, tahun) bila belum ada. INSERT IGNORE di luar
     * transaksi: pemanggil serentak yang kalah cukup mengabaikan baris ganda.
     */
    private function ensureCounter(int $documentTypeId, int $year): void
    {
        if (Counter::query()->where('document_type_id', $documentTypeId)->where('year', $year)->exists()) {
            return;
        }

        Counter::query()->insertOrIgnore([
            'document_type_id' => $documentTypeId,
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
