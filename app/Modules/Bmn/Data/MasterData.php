<?php

namespace App\Modules\Bmn\Data;

use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Masukan kategori atau lokasi barang yang sudah tervalidasi.
 */
final readonly class MasterData
{
    public const CATEGORY = 'category';

    public const LOCATION = 'location';

    /**
     * @param  array<string, bool|int|string|null>  $attributes
     */
    public function __construct(
        public string $kind,
        public array $attributes,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(string $kind, array $input, ?int $ignoreId = null): self
    {
        if ($kind === self::CATEGORY) {
            $valid = Input::validate($input, [
                'name' => ['required', 'string', 'max:100', Rule::unique('bmn_categories', 'name')->ignore($ignoreId)],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'is_active' => ['nullable', 'boolean'],
            ], ['name' => __('bmn.attributes.category_name')]);

            return new self($kind, [
                'name' => (string) $valid['name'],
                'sort_order' => (int) ($valid['sort_order'] ?? 0),
                'is_active' => (bool) ($valid['is_active'] ?? true),
            ]);
        }

        if ($kind === self::LOCATION) {
            $building = is_string($input['building'] ?? null) ? trim($input['building']) : null;

            $valid = Input::validate($input, [
                'building' => ['required', 'string', 'max:100'],
                'room' => ['required', 'string', 'max:100', Rule::unique('bmn_locations', 'room')->where('building', $building)->ignore($ignoreId)],
                'description' => ['nullable', 'string', 'max:255'],
                'is_active' => ['nullable', 'boolean'],
            ]);

            return new self($kind, [
                'building' => (string) $valid['building'],
                'room' => (string) $valid['room'],
                'description' => isset($valid['description']) ? (string) $valid['description'] : null,
                'is_active' => (bool) ($valid['is_active'] ?? true),
            ]);
        }

        throw new InvalidArgumentException("Jenis data rujukan BMN tidak dikenal: {$kind}");
    }
}
