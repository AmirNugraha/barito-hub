<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Modules\Persuratan\Numbering\LetterNumberFormatter;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau mengubah data rujukan Persuratan dari panel: kategori
 * template, klasifikasi arsip (induk dan tingkat diturunkan dari kode),
 * format nomor (pola diperiksa LetterNumberFormatter; satu format bawaan),
 * dan jenis naskah.
 */
final class SaveReferenceData
{
    /**
     * @var array<string, class-string<Model>>
     */
    private const MODELS = [
        ReferenceData::CATEGORY => TemplateCategory::class,
        ReferenceData::CLASSIFICATION => Classification::class,
        ReferenceData::NUMBER_FORMAT => NumberFormat::class,
        ReferenceData::DOCUMENT_TYPE => DocumentType::class,
    ];

    public function __construct(
        private readonly LetterNumberFormatter $formatter,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  Model|null  $record  null untuk data baru
     *
     * @throws ValidationException
     */
    public function __invoke(User $actor, ReferenceData $data, ?Model $record = null): Model
    {
        $class = self::MODELS[$data->kind];
        $record === null
            ? Gate::forUser($actor)->authorize('create', $class)
            : Gate::forUser($actor)->authorize('update', $record);

        $values = $this->prepare($data);

        /** @var array{0: Model, 1: list<string>} $result */
        $result = DB::transaction(function () use ($class, $record, $values, $data): array {
            $model = $record ?? new $class;
            $model->fill($values);

            if ($data->kind === ReferenceData::NUMBER_FORMAT && ($values['is_default'] ?? false) === true) {
                NumberFormat::query()->where('is_default', true)->when($model->exists, fn ($query) => $query->whereKeyNot($model->getKey()))->update(['is_default' => false]);
            }

            $changed = array_keys($model->getDirty());
            $model->save();

            return [$model, $changed];
        });

        [$saved, $changed] = $result;

        $this->events->record('surat.reference.saved', 'persuratan', EventOutcome::Success, $saved, $actor, [
            'kind' => $data->kind,
            'created' => $saved->wasRecentlyCreated,
            'changed_fields' => $changed,
        ]);

        return $saved;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function prepare(ReferenceData $data): array
    {
        $values = $data->values;

        if ($data->kind === ReferenceData::NUMBER_FORMAT) {
            $errors = $this->formatter->errors((string) $values['pattern']);

            if ($errors !== []) {
                throw ValidationException::withMessages(['pattern' => $errors]);
            }
        }

        if ($data->kind === ReferenceData::CLASSIFICATION) {
            $code = (string) $values['code'];
            $level = substr_count($code, '.') + 1;
            $parentId = null;

            if ($level > 1) {
                $parentCode = substr($code, 0, (int) strrpos($code, '.'));
                $parentId = Classification::query()->where('code', $parentCode)->value('id');

                if ($parentId === null) {
                    throw ValidationException::withMessages(['code' => __('persuratan.errors.parent_missing', ['parent' => $parentCode])]);
                }
            }

            $values['level'] = $level;
            $values['parent_id'] = $parentId;
        }

        return $values;
    }
}
