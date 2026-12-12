<?php

namespace App\Modules\Persuratan\Filament\Resources\OutgoingLetters\Pages;

use App\Modules\Persuratan\Actions\ExportLetterRegister;
use App\Modules\Persuratan\Actions\IssueLetterNumber;
use App\Modules\Persuratan\Data\IssueNumberData;
use App\Modules\Persuratan\Data\RegisterFilter;
use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Filament\Resources\OutgoingLetters\OutgoingLetterResource;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Filament\PanelUser;
use App\Shared\Models\Unit;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOutgoingLetters extends ListRecords
{
    protected static string $resource = OutgoingLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->issueAction(), $this->exportAction()];
    }

    /**
     * Saringan tabel yang sedang dipakai, dalam bentuk masukan RegisterFilter.
     *
     * @return array<string, mixed>
     */
    public function currentRegisterFilter(): array
    {
        $input = [];

        foreach (['document_type_id', 'channel', 'unit_id', 'year', 'status'] as $name) {
            $input[$name] = $this->getTableFilterState($name)['value'] ?? null;
        }

        return $input;
    }

    private function issueAction(): Action
    {
        return Action::make('issue')
            ->label(__('persuratan.register.issue'))
            ->icon(Heroicon::OutlinedPlusCircle)
            ->visible(fn (): bool => Gate::allows('issue', OutgoingLetter::class))
            ->modalWidth('3xl')
            ->schema([Grid::make(2)->schema([
                Select::make('document_type_id')->label(__('persuratan.register.columns.document_type'))
                    ->options(fn (): array => DocumentType::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->required(),
                Select::make('classification_id')->label(__('persuratan.register.columns.classification'))
                    ->options(fn (): array => Classification::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name'])
                        ->mapWithKeys(fn (Classification $item): array => [$item->id => $item->code.' - '.$item->name])->all())
                    ->searchable()
                    ->required(),
                Select::make('unit_id')->label(__('persuratan.register.columns.unit'))
                    ->options(fn (): array => Unit::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->default(fn (): ?int => PanelUser::get()->unit_id)
                    ->required(),
                DatePicker::make('letter_date')->label(__('persuratan.register.columns.letter_date'))
                    ->default(fn (): string => now()->toDateString())
                    ->required(),
                TextInput::make('subject')->label(__('persuratan.register.columns.subject'))->required()->maxLength(500)->columnSpanFull(),
                TextInput::make('recipient')->label(__('persuratan.register.columns.recipient'))->required()->maxLength(255),
                TextInput::make('signatory')->label(__('persuratan.register.columns.signatory'))->required()->maxLength(150),
                Select::make('channel')->label(__('persuratan.register.columns.channel'))
                    ->options(array_combine(
                        array_map(fn (LetterChannel $channel): string => $channel->value, LetterChannel::cases()),
                        array_map(fn (LetterChannel $channel): string => $channel->label(), LetterChannel::cases()),
                    ))
                    ->default(LetterChannel::Srikandi->value)
                    ->live()
                    ->required(),
                TextInput::make('srikandi_ref')->label(__('persuratan.register.columns.srikandi_ref'))
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => $get('channel') === LetterChannel::Srikandi->value),
            ])])
            ->action(function (array $data): void {
                try {
                    $letter = app(IssueLetterNumber::class)(PanelUser::get(), IssueNumberData::fromInput($data));
                } catch (ValidationException $exception) {
                    $messages = [];

                    foreach ($exception->errors() as $field => $errors) {
                        $messages['mountedActions.0.data.'.$field] = $errors;
                    }

                    throw ValidationException::withMessages($messages);
                }

                Notification::make()->success()
                    ->title(__('persuratan.register.issued', ['number' => $letter->full_number]))
                    ->persistent()
                    ->send();
            });
    }

    private function exportAction(): Action
    {
        return Action::make('export')
            ->label(__('persuratan.register.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('export', OutgoingLetter::class))
            ->action(function (): StreamedResponse {
                $export = app(ExportLetterRegister::class)(PanelUser::get(), RegisterFilter::fromArray($this->currentRegisterFilter()));

                return response()->streamDownload(function () use ($export): void {
                    echo $export['contents'];
                }, $export['name'], [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'no-store, private',
                ]);
            });
    }
}
