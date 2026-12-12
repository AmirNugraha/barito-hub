<?php

namespace App\Modules\Bmn\Data;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\RepairStatus;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Masukan perubahan tahap perbaikan. Kondisi setelah selesai hanya baik atau
 * rusak ringan; perbaikan yang gagal memakai tahap tidak_bisa_diperbaiki.
 */
final readonly class RepairProgressData
{
    public function __construct(
        public RepairStatus $status,
        public ?string $actionTaken = null,
        public ?string $technicianOrVendor = null,
        public ?string $cost = null,
        public ItemCondition $conditionAfter = ItemCondition::Good,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $valid = Input::validate($input, [
            'status' => ['required', Rule::enum(RepairStatus::class)],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'technician_or_vendor' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999', 'decimal:0,2'],
            'condition' => ['nullable', Rule::in([ItemCondition::Good->value, ItemCondition::MinorDamage->value])],
        ]);

        return new self(
            status: RepairStatus::from((string) $valid['status']),
            actionTaken: isset($valid['action_taken']) ? (string) $valid['action_taken'] : null,
            technicianOrVendor: isset($valid['technician_or_vendor']) ? (string) $valid['technician_or_vendor'] : null,
            cost: isset($valid['cost']) ? number_format((float) $valid['cost'], 2, '.', '') : null,
            conditionAfter: isset($valid['condition']) ? ItemCondition::from((string) $valid['condition']) : ItemCondition::Good,
        );
    }
}
