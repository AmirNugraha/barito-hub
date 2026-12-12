<?php

namespace App\Modules\Bmn\Data;

use Illuminate\Validation\ValidationException;

/**
 * Masukan laporan kerusakan.
 */
final readonly class RepairData
{
    public function __construct(
        public string $problem,
        public ?string $technicianOrVendor = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $valid = Input::validate($input, [
            'problem' => ['required', 'string', 'max:1000'],
            'technician_or_vendor' => ['nullable', 'string', 'max:150'],
        ]);

        return new self((string) $valid['problem'], isset($valid['technician_or_vendor']) ? (string) $valid['technician_or_vendor'] : null);
    }
}
