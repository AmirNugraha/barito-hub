<?php

namespace App\Modules\Bmn\Filament\Resources\Items\Pages;

use App\Modules\Bmn\Actions\ImportItems;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Support\FormErrors;
use App\Modules\Bmn\Models\Item;
use App\Shared\Filament\PanelUser;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ListItems extends ListRecords
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import')
                ->label(__('bmn.import.action'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('import', Item::class))
                ->schema([
                    FileUpload::make('file')
                        ->label(__('bmn.attributes.file'))
                        ->helperText(__('bmn.import.file_help'))
                        ->acceptedFileTypes([
                            'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(2048)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $file = $data['file'] ?? null;

                    if (! $file instanceof UploadedFile) {
                        return;
                    }

                    $result = FormErrors::map(FormErrors::ACTION, fn (): array => app(ImportItems::class)(PanelUser::get(), $file));

                    if ($result['errors'] !== []) {
                        Notification::make()->danger()
                            ->title(__('bmn.import.failed'))
                            ->body(Str::limit(implode("\n", array_slice($result['errors'], 0, 20)), 2000))
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()->success()->title(__('bmn.import.done', ['count' => $result['imported']]))->send();
                }),
        ];
    }
}
