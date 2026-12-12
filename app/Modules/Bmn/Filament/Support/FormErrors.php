<?php

namespace App\Modules\Bmn\Filament\Support;

use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Menjalankan Action dan memetakan galat validasinya ke isian formulir
 * Filament: "data." untuk halaman, "mountedActions.0.data." untuk modal aksi.
 */
final class FormErrors
{
    public const PAGE = 'data.';

    public const ACTION = 'mountedActions.0.data.';

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @param  array<string, string>  $rename  nama kolom Action => nama isian formulir
     * @return T
     *
     * @throws ValidationException
     */
    public static function map(string $prefix, Closure $callback, array $rename = []): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $exception) {
            $messages = [];

            foreach ($exception->errors() as $field => $errors) {
                $messages[$prefix.($rename[$field] ?? $field)] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }
    }
}
