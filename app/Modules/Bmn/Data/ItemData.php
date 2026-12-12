<?php

namespace App\Modules\Bmn\Data;

use App\Modules\Bmn\Enums\ItemCondition;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Masukan pendaftaran barang (panel dan impor S7). Kode barang dan NUP
 * opsional, tetapi diisi berpasangan dan pasangannya unik.
 */
final readonly class ItemData
{
    public function __construct(
        public int $categoryId,
        public int $locationId,
        public int $unitId,
        public string $name,
        public ItemCondition $condition = ItemCondition::Good,
        public ?string $assetCode = null,
        public ?int $nup = null,
        public ?string $brand = null,
        public ?string $model = null,
        public ?string $serialNumber = null,
        public ?int $acquisitionYear = null,
        public ?string $notes = null,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('bmn_categories', 'id')->where('is_active', true)],
            'location_id' => ['required', 'integer', Rule::exists('bmn_locations', 'id')->where('is_active', true)],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:150'],
            'condition' => ['nullable', Rule::enum(ItemCondition::class)],
            'asset_code' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/', 'required_with:nup'],
            'nup' => ['nullable', 'integer', 'min:1', 'max:999999', 'required_with:asset_code'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'acquisition_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $valid = Input::validate($input, self::rules());

        return new self(
            categoryId: (int) $valid['category_id'],
            locationId: (int) $valid['location_id'],
            unitId: (int) $valid['unit_id'],
            name: (string) $valid['name'],
            condition: isset($valid['condition']) ? ItemCondition::from((string) $valid['condition']) : ItemCondition::Good,
            assetCode: isset($valid['asset_code']) ? (string) $valid['asset_code'] : null,
            nup: isset($valid['nup']) ? (int) $valid['nup'] : null,
            brand: isset($valid['brand']) ? (string) $valid['brand'] : null,
            model: isset($valid['model']) ? (string) $valid['model'] : null,
            serialNumber: isset($valid['serial_number']) ? (string) $valid['serial_number'] : null,
            acquisitionYear: isset($valid['acquisition_year']) ? (int) $valid['acquisition_year'] : null,
            notes: isset($valid['notes']) ? (string) $valid['notes'] : null,
        );
    }
}
