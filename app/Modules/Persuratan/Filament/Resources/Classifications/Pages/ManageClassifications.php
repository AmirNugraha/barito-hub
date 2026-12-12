<?php

namespace App\Modules\Persuratan\Filament\Resources\Classifications\Pages;

use App\Modules\Persuratan\Actions\ImportClassifications;
use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\Classifications\ClassificationResource;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use App\Modules\Persuratan\Models\Classification;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Filament\PanelUser;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class ManageClassifications extends ManageRecords
{
    protected static string $resource = ClassificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReferenceActions::create(ReferenceData::CLASSIFICATION),
            Action::make('importCsv')
                ->label(__('persuratan.import.action'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', Classification::class))
                ->schema([
                    FileUpload::make('file')
                        ->label(__('persuratan.import.file'))
                        ->helperText(__('persuratan.import.file_help'))
                        ->acceptedFileTypes(FileCategory::EmployeeImport->acceptedMimes())
                        ->maxSize(FileCategory::EmployeeImport->maxKilobytes())
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, ImportClassifications $import, EventRecorder $events): void {
                    $actor = PanelUser::get();
                    Gate::forUser($actor)->authorize('create', Classification::class);

                    $file = $data['file'] ?? null;

                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    $result = $import((string) $file->getRealPath());

                    if ($result['errors'] !== []) {
                        Notification::make()->danger()
                            ->title(__('persuratan.import.failed', ['errors' => '']))
                            ->body(implode("\n", array_slice($result['errors'], 0, 10)))
                            ->send();

                        return;
                    }

                    $events->record('surat.classification.imported', 'persuratan', EventOutcome::Success, null, $actor, [
                        'imported' => $result['imported'],
                    ]);

                    Notification::make()->success()->title(__('persuratan.import.done', ['count' => $result['imported']]))->send();
                }),
        ];
    }
}
