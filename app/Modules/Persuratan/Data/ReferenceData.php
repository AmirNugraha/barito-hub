<?php

namespace App\Modules\Persuratan\Data;

use App\Modules\Persuratan\Actions\ImportClassifications;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Data rujukan Persuratan dari form panel: kategori template, klasifikasi
 * arsip, format nomor, atau jenis naskah. $kind menentukan aturan; nilai
 * yang lolos validasi ada di $values (nama kolom tabel).
 */
final readonly class ReferenceData
{
    public const CATEGORY = 'template_category';

    public const CLASSIFICATION = 'classification';

    public const NUMBER_FORMAT = 'number_format';

    public const DOCUMENT_TYPE = 'document_type';

    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public string $kind,
        public array $values,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  int|null  $ignoreId  id baris yang sedang diubah (aturan unik)
     *
     * @throws ValidationException
     */
    public static function fromInput(string $kind, array $input, ?int $ignoreId = null): self
    {
        $input = Input::clean($input);

        if (isset($input['code']) && is_string($input['code'])) {
            $input['code'] = mb_strtoupper($input['code']);
        }

        $valid = Validator::make($input, self::rules($kind, $ignoreId), [], __('persuratan.attributes'))->validate();

        foreach (['is_active', 'is_default'] as $flag) {
            if (array_key_exists($flag, self::rules($kind, $ignoreId))) {
                $valid[$flag] = (bool) ($valid[$flag] ?? $flag === 'is_active');
            }
        }

        if (array_key_exists('sort_order', $valid)) {
            $valid['sort_order'] = (int) ($valid['sort_order'] ?? 0);
        }

        return new self($kind, $valid);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function rules(string $kind, ?int $ignoreId): array
    {
        return match ($kind) {
            self::CATEGORY => [
                'name' => ['required', 'string', 'max:100', Rule::unique('surat_template_categories', 'name')->ignore($ignoreId)],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ],
            self::CLASSIFICATION => [
                'code' => ['required', 'string', 'max:60', 'regex:'.ImportClassifications::CODE_PATTERN, Rule::unique('surat_classifications', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:255'],
                'is_active' => ['nullable', 'boolean'],
            ],
            self::NUMBER_FORMAT => [
                'name' => ['required', 'string', 'max:100', Rule::unique('surat_number_formats', 'name')->ignore($ignoreId)],
                'pattern' => ['required', 'string', 'max:200'],
                'is_default' => ['nullable', 'boolean'],
                'is_active' => ['nullable', 'boolean'],
            ],
            self::DOCUMENT_TYPE => [
                'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9]{1,20}$/', Rule::unique('surat_document_types', 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:100'],
                'format_id' => ['required', 'integer', Rule::exists('surat_number_formats', 'id')],
                'is_active' => ['nullable', 'boolean'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ],
            default => throw new \InvalidArgumentException('Jenis data rujukan tidak dikenal: '.$kind),
        };
    }
}
