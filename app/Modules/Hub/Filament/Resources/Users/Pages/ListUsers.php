<?php

namespace App\Modules\Hub\Filament\Resources\Users\Pages;

use App\Modules\Hub\Actions\Users\ImportEmployees;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    /**
     * CSV baris yang gagal pada impor terakhir, untuk diunduh.
     */
    public ?string $importFailuresCsv = null;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            $this->importAction(),
            ActionGroup::make([
                $this->sampleAction(),
                $this->failuresAction(),
            ])->icon(Heroicon::OutlinedEllipsisVertical),
        ];
    }

    private function importAction(): Action
    {
        return Action::make('importCsv')
            ->label(__('hub.users.import.action'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('create', User::class))
            ->schema([
                FileUpload::make('file')
                    ->label(__('hub.users.import.file'))
                    ->helperText(__('hub.users.import.file_help'))
                    ->disk('local')
                    ->directory('imports')
                    ->visibility('private')
                    ->acceptedFileTypes(FileCategory::EmployeeImport->acceptedMimes())
                    ->maxSize(FileCategory::EmployeeImport->maxKilobytes())
                    ->required(),
            ])
            ->action(function (array $data, ImportEmployees $import): void {
                $path = (string) $data['file'];

                try {
                    $report = $import(CurrentUser::get(), Storage::disk('local')->path($path));
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->validator->errors()->first())->send();

                    return;
                } finally {
                    Storage::disk('local')->delete($path);
                }

                $this->importFailuresCsv = $report->failed() > 0 ? $report->failuresCsv() : null;

                $lines = array_map(fn (array $failure): string => __('hub.users.import.failure_line', [
                    'line' => $failure['line'],
                    'email' => $failure['email'] === '' ? '-' : $failure['email'],
                    'errors' => implode('; ', $failure['errors']),
                ]), array_slice($report->failures, 0, 10));

                $notification = Notification::make()
                    ->title(__('hub.users.import.done', [
                        'created' => $report->created,
                        'updated' => $report->updated,
                        'failed' => $report->failed(),
                    ]))
                    ->body($lines === [] ? null : implode("\n", $lines))
                    ->status($report->failed() === 0 ? 'success' : 'warning');

                if ($report->failed() > 0) {
                    $notification->persistent();
                }

                $notification->send();
            });
    }

    private function sampleAction(): Action
    {
        return Action::make('sampleCsv')
            ->label(__('hub.users.import.sample'))
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->visible(fn (): bool => Gate::allows('create', User::class))
            ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                echo implode(',', ImportEmployees::COLUMNS)."\n";
                echo "Nama Pegawai,199001012020121001,nama.pegawai@example.com,TU\n";
            }, 'contoh-impor-pegawai.csv', ['Content-Type' => 'text/csv; charset=UTF-8']));
    }

    private function failuresAction(): Action
    {
        return Action::make('downloadImportFailures')
            ->label(__('hub.users.import.download_failures'))
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->visible(fn (): bool => $this->importFailuresCsv !== null)
            ->action(function (): StreamedResponse {
                $csv = (string) $this->importFailuresCsv;

                return response()->streamDownload(function () use ($csv): void {
                    echo $csv;
                }, 'impor-pegawai-gagal.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }
}
