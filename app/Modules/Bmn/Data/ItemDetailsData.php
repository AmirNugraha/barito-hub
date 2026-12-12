<?php

namespace App\Modules\Bmn\Data;

use Illuminate\Validation\ValidationException;

/**
 * Masukan ubah data barang. Lokasi, status, dan kondisi tidak termasuk:
 * ketiganya hanya berubah lewat pemindahan, peminjaman, dan perbaikan, agar
 * riwayatnya lengkap (ADR 0006).
 */
final readonly class ItemDetailsData
{
    public function __construct(
        public int $categoryId,
        public int $unitId,
        public string $name,
        public ?string $assetCode = null,
        public ?int $nup = null,
        public ?string $brand = null,
        public ?string $model = null,
        public ?string $serialNumber = null,
        public ?int $acquisitionYear = null,
        public ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        $rules = array_diff_key(ItemData::rules(), array_flip(['location_id', 'condition']));
        $valid = Input::validate($input, $rules);

        return new self(
            categoryId: (int) $valid['category_id'],
            unitId: (int) $valid['unit_id'],
            name: (string) $valid['name'],
            assetCode: isset($valid['asset_code']) ? (string) $valid['asset_code'] : null,
            nup: isset($valid['nup']) ? (int) $valid['nup'] : null,
            brand: isset($valid['brand']) ? (string) $valid['brand'] : null,
            model: isset($valid['model']) ? (string) $valid['model'] : null,
            serialNumber: isset($valid['serial_number']) ? (string) $valid['serial_number'] : null,
            acquisitionYear: isset($valid['acquisition_year']) ? (int) $valid['acquisition_year'] : null,
            notes: isset($valid['notes']) ? (string) $valid['notes'] : null,
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toAttributes(): array
    {
        return [
            'category_id' => $this->categoryId,
            'unit_id' => $this->unitId,
            'name' => $this->name,
            'asset_code' => $this->assetCode,
            'nup' => $this->nup,
            'brand' => $this->brand,
            'model' => $this->model,
            'serial_number' => $this->serialNumber,
            'acquisition_year' => $this->acquisitionYear,
            'notes' => $this->notes,
        ];
    }
}
