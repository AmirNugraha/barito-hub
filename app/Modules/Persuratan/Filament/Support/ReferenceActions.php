<?php

namespace App\Modules\Persuratan\Filament\Support;

use App\Modules\Persuratan\Actions\SaveReferenceData;
use App\Modules\Persuratan\Data\ReferenceData;
use App\Shared\Filament\PanelUser;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Tombol buat dan ubah data rujukan Persuratan yang menyimpan lewat Action
 * SaveReferenceData (validasi DTO, Policy, dan catatan kejadian).
 */
final class ReferenceActions
{
    public static function create(string $kind): CreateAction
    {
        return CreateAction::make()
            ->using(fn (array $data): Model => self::save($kind, $data, null));
    }

    public static function edit(string $kind): EditAction
    {
        return EditAction::make()
            ->using(fn (Model $record, array $data): Model => self::save($kind, $data, $record));
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private static function save(string $kind, array $data, ?Model $record): Model
    {
        $id = $record?->getKey();

        try {
            return app(SaveReferenceData::class)(PanelUser::get(), ReferenceData::fromInput($kind, $data, is_int($id) ? $id : null), $record);
        } catch (ValidationException $exception) {
            $messages = [];

            foreach ($exception->errors() as $field => $errors) {
                $messages['mountedActions.0.data.'.$field] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }
    }
}
