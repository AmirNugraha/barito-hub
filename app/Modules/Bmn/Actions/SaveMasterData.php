<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\MasterData;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Location;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Menyimpan kategori atau lokasi barang (Operator BMN).
 */
final class SaveMasterData
{
    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(User $operator, MasterData $data, ?Model $record = null): Model
    {
        $class = $data->kind === MasterData::CATEGORY ? Category::class : Location::class;

        if ($record === null) {
            Gate::forUser($operator)->authorize('create', $class);
            $record = new $class;
        } else {
            Gate::forUser($operator)->authorize('update', $record);
        }

        $record->fill($data->attributes);
        $created = ! $record->exists;
        $changed = array_keys($record->getDirty());
        $record->save();

        $this->events->record('bmn.reference.saved', 'bmn', EventOutcome::Success, $record, $operator, [
            'kind' => $data->kind,
            'created' => $created,
            'changed_fields' => $changed,
        ]);

        return $record;
    }
}
