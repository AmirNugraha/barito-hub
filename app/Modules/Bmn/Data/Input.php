<?php

namespace App\Modules\Bmn\Data;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validasi masukan bersama untuk DTO BMN: teks dirapikan (string kosong
 * menjadi null), pesan memakai nama atribut berbahasa Indonesia.
 */
final readonly class Input
{
    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $names  nama atribut pengganti
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function validate(array $input, array $rules, array $names = []): array
    {
        $input = array_map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $input);

        /** @var array<string, string> $attributes */
        $attributes = __('bmn.attributes');

        return Validator::make($input, $rules, [], [...$attributes, ...$names])->validate();
    }
}
