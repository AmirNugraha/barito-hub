<?php

namespace App\Modules\Persuratan\Filament\Resources\Templates\RelationManagers;

use App\Modules\Persuratan\Actions\Templates\ActivateTemplateVersion;
use App\Modules\Persuratan\Actions\Templates\UploadTemplateVersion;
use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Enums\FileCategory;
use App\Shared\Filament\PanelUser;
use App\Shared\Support\SignedLink;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Riwayat versi template: unggah versi baru, jadikan versi lama aktif lagi,
 * dan unduh versi tertentu (khusus operator).
 */
class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('persuratan.templates.versions');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $category = FileCategory::LetterTemplate;

        return $table
            ->defaultSort('version', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('uploader'))
            ->columns([
                TextColumn::make('version')->label(__('persuratan.library.version'))->prefix('v'),
                IconColumn::make('is_current')
                    ->label(__('persuratan.templates.is_current'))
                    ->state(fn (TemplateVersion $record): bool => $this->template()->current_version_id === $record->id)
                    ->boolean(),
                TextColumn::make('notes')->label(__('persuratan.attributes.notes'))->placeholder('-'),
                TextColumn::make('uploader.name')->label(__('persuratan.templates.uploaded_by'))->placeholder('-'),
                TextColumn::make('created_at')->label(__('persuratan.templates.uploaded_at'))->dateTime('d-m-Y H:i'),
            ])
            ->headerActions([
                Action::make('uploadVersion')
                    ->label(__('persuratan.templates.upload_version'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('persuratan.attributes.file'))
                            ->helperText(__('persuratan.templates.file_help', ['max' => $category->maxKilobytes()]))
                            ->acceptedFileTypes($category->acceptedMimes())
                            ->maxSize($category->maxKilobytes())
                            ->storeFiles(false)
                            ->required(),
                        TextInput::make('notes')->label(__('persuratan.attributes.notes'))->maxLength(500),
                    ])
                    ->action(function (array $data, Action $action): void {
                        $file = $data['file'] ?? null;

                        if (! $file instanceof UploadedFile) {
                            $action->halt();

                            return;
                        }

                        try {
                            $version = app(UploadTemplateVersion::class)(PanelUser::get(), $this->template(), $file, isset($data['notes']) ? (string) $data['notes'] : null);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->validator->errors()->first())->send();

                            return;
                        }

                        Notification::make()->success()->title(__('persuratan.templates.uploaded', ['version' => $version->version]))->send();
                    }),
            ])
            ->recordActions([
                Action::make('download')
                    ->label(__('persuratan.library.download'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (TemplateVersion $record): string => SignedLink::route('persuratan.template-versions.download', ['version' => $record->public_id])),
                Action::make('activate')
                    ->label(__('persuratan.templates.activate'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->visible(fn (TemplateVersion $record): bool => $this->template()->current_version_id !== $record->id)
                    ->action(function (TemplateVersion $record): void {
                        app(ActivateTemplateVersion::class)(PanelUser::get(), $record);
                        $this->template()->refresh();

                        Notification::make()->success()->title(__('persuratan.templates.activated', ['version' => $record->version]))->send();
                    }),
            ]);
    }

    private function template(): Template
    {
        /** @var Template */
        return $this->getOwnerRecord();
    }
}
