<?php

namespace App\Modules\Hub\Data;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Isi usulan layanan dari formulir /usulan-layanan.
 */
final readonly class ProposalData
{
    public function __construct(
        public string $title,
        public string $description,
        public ?string $referenceUrl = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $input = array_map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $input);

        /** @var array{title: string, description: string, reference_url?: string|null} $valid */
        $valid = Validator::make($input, [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'reference_url' => ['nullable', 'url:https,http', 'max:500'],
        ], [], __('proposals.attributes'))->validate();

        return new self($valid['title'], $valid['description'], $valid['reference_url'] ?? null);
    }
}
