<?php

namespace App\Modules\Persuratan\Data;

/**
 * Pembersih masukan form: string dipangkas, string kosong menjadi null.
 */
final readonly class Input
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function clean(array $input): array
    {
        return array_map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $input);
    }
}
