<?php

namespace App\Modules\Persuratan\Data;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Data template dari form pustaka template (tanpa berkas; berkas lewat
 * UploadTemplateVersion).
 */
final readonly class TemplateData
{
    public function __construct(
        public int $categoryId,
        public string $title,
        public ?string $description,
        public bool $isActive,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public static function fromInput(array $input): self
    {
        /** @var array{category_id: int|string, title: string, description?: string|null, is_active?: bool|null} $valid */
        $valid = Validator::make(Input::clean($input), [
            'category_id' => ['required', 'integer', Rule::exists('surat_template_categories', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ], [], __('persuratan.attributes'))->validate();

        return new self(
            categoryId: (int) $valid['category_id'],
            title: $valid['title'],
            description: $valid['description'] ?? null,
            isActive: (bool) ($valid['is_active'] ?? true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'category_id' => $this->categoryId,
            'title' => $this->title,
            'description' => $this->description,
            'is_active' => $this->isActive,
        ];
    }
}
