<?php

namespace App\Modules\Persuratan\Filament\Resources\Templates\Pages;

use App\Modules\Persuratan\Actions\Templates\CreateTemplate as CreateTemplateAction;
use App\Modules\Persuratan\Data\TemplateData;
use App\Modules\Persuratan\Filament\Resources\Templates\TemplateResource;
use App\Shared\Filament\PanelUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CreateTemplate extends CreateRecord
{
    protected static string $resource = TemplateResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $file = $data['file'] ?? null;

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['data.file' => __('validation.required', ['attribute' => __('persuratan.attributes.file')])]);
        }

        try {
            return app(CreateTemplateAction::class)(PanelUser::get(), TemplateData::fromInput($data), $file, isset($data['notes']) ? (string) $data['notes'] : null);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['data.file' => $exception->errors()['file'] ?? $exception->validator->errors()->all()]);
        }
    }
}
