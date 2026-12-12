<?php

namespace App\Modules\Bmn\Filament\Support;

use App\Modules\Bmn\Actions\SaveMasterData;
use App\Modules\Bmn\Data\MasterData;
use App\Shared\Filament\PanelUser;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Tombol buat dan ubah kategori atau lokasi yang menyimpan lewat SaveMasterData.
 */
final class MasterActions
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
     */
    private static function save(string $kind, array $data, ?Model $record): Model
    {
        $id = $record?->getKey();

        return FormErrors::map(FormErrors::ACTION, fn (): Model => app(SaveMasterData::class)(
            PanelUser::get(),
            MasterData::fromInput($kind, $data, is_int($id) ? $id : null),
            $record,
        ));
    }
}
