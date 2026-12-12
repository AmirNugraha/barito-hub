<?php

namespace App\Modules\Bmn\Data;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Masukan peminjaman. Peminjam harus pegawai aktif; jatuh tempo setelah
 * sekarang. Tanggal tanpa jam dianggap akhir hari itu.
 */
final readonly class LoanData
{
    public function __construct(
        public int $borrowerId,
        public string $purpose,
        public CarbonImmutable $dueAt,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $valid = Input::validate($input, [
            'borrower_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'purpose' => ['required', 'string', 'max:255'],
            'due_at' => ['required', 'date', 'after:now'],
        ]);

        $due = CarbonImmutable::parse((string) $valid['due_at']);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $valid['due_at']) === 1) {
            $due = $due->endOfDay();
        }

        return new self((int) $valid['borrower_id'], (string) $valid['purpose'], $due);
    }
}
