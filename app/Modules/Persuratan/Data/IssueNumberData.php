<?php

namespace App\Modules\Persuratan\Data;

use App\Modules\Persuratan\Enums\LetterChannel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Masukan penerbitan nomor yang sudah tervalidasi. Tahun nomor diambil dari
 * tanggal surat: tahun berjalan, atau tahun sebelumnya untuk penomoran
 * susulan di awal Januari.
 */
final readonly class IssueNumberData
{
    public function __construct(
        public int $documentTypeId,
        public int $classificationId,
        public int $unitId,
        public CarbonImmutable $letterDate,
        public string $subject,
        public string $recipient,
        public string $signatory,
        public LetterChannel $channel,
        public ?string $srikandiRef = null,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $today = CarbonImmutable::now();

        return [
            'document_type_id' => ['required', 'integer', Rule::exists('surat_document_types', 'id')->where('is_active', true)],
            'classification_id' => ['required', 'integer', Rule::exists('surat_classifications', 'id')->where('is_active', true)],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)],
            'letter_date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$today->subYear()->startOfYear()->toDateString(),
                'before_or_equal:'.$today->endOfYear()->toDateString(),
            ],
            'subject' => ['required', 'string', 'max:500'],
            'recipient' => ['required', 'string', 'max:255'],
            'signatory' => ['required', 'string', 'max:150'],
            'channel' => ['required', Rule::enum(LetterChannel::class)],
            'srikandi_ref' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $input = array_map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $input);

        /** @var array{document_type_id: int|string, classification_id: int|string, unit_id: int|string, letter_date: string, subject: string, recipient: string, signatory: string, channel: string, srikandi_ref?: string|null} $valid */
        $valid = Validator::make($input, self::rules(), [], __('persuratan.attributes'))->validate();

        return new self(
            documentTypeId: (int) $valid['document_type_id'],
            classificationId: (int) $valid['classification_id'],
            unitId: (int) $valid['unit_id'],
            letterDate: CarbonImmutable::createFromFormat('Y-m-d', $valid['letter_date'])->startOfDay(),
            subject: $valid['subject'],
            recipient: $valid['recipient'],
            signatory: $valid['signatory'],
            channel: LetterChannel::from($valid['channel']),
            srikandiRef: $valid['srikandi_ref'] ?? null,
        );
    }
}
