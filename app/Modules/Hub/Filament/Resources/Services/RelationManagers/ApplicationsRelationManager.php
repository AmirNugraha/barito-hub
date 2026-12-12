<?php

namespace App\Modules\Hub\Filament\Resources\Services\RelationManagers;

use App\Modules\Hub\Actions\Applications\CreateApplication;
use App\Modules\Hub\Actions\Applications\DeleteApplication;
use App\Modules\Hub\Actions\Applications\ReorderApplications;
use App\Modules\Hub\Actions\Applications\SetApplicationHealthCheck;
use App\Modules\Hub\Actions\Applications\UpdateApplication;
use App\Modules\Hub\Data\ApplicationData;
use App\Modules\Hub\Filament\Resources\Services\Schemas\AccessRulesFields;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Aplikasi di bawah satu layanan. URL aplikasi hanya terlihat di panel ini,
 * tidak pernah di katalog publik.
 */
class ApplicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'applications';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('hub.applications.plural');
    }

    public static function getModelLabel(): string
    {
        return __('hub.applications.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.applications.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('update', $ownerRecord);
    }

    public function form(Schema $schema): Schema
    {
        $isAdministrator = CurrentUser::isAdministrator();

        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label(__('hub.applications.fields.name'))
                    ->required()
                    ->maxLength(150),
                TextInput::make('slug')
                    ->label(__('hub.applications.fields.slug'))
                    ->helperText(__('hub.applications.fields.slug_help'))
                    ->alphaDash()
                    ->maxLength(150)
                    ->unique(Application::class, 'slug', ignoreRecord: true)
                    ->disabledOn('edit')
                    ->visible($isAdministrator),
                TextInput::make('url')
                    ->label(__('hub.applications.fields.url'))
                    ->helperText(__('hub.applications.fields.url_help'))
                    ->required()
                    ->maxLength(2048)
                    ->regex('#^(https?://|/)#i')
                    ->validationMessages(['regex' => __('hub.applications.errors.url_format')])
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label(__('hub.applications.fields.description'))
                    ->maxLength(1000)
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('owner_unit')
                    ->label(__('hub.applications.fields.owner_unit'))
                    ->helperText(__('hub.applications.fields.owner_unit_help'))
                    ->maxLength(100),
                Toggle::make('is_active')
                    ->label(__('hub.applications.fields.is_active'))
                    ->default(true),
                Section::make(__('hub.access.section'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible($isAdministrator)
                    ->schema([
                        Toggle::make('inherit_access')
                            ->label(__('hub.access.inherit_access'))
                            ->helperText(__('hub.access.inherit_access_help'))
                            ->default(true)
                            ->live()
                            ->columnSpanFull(),
                        Section::make()
                            ->contained(false)
                            ->columns(2)
                            ->columnSpanFull()
                            ->hidden(fn (Get $get): bool => (bool) $get('inherit_access'))
                            ->schema(AccessRulesFields::make()),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label(__('hub.applications.fields.name'))
                    ->description(fn (Application $record): string => '/go/'.$record->slug),
                TextColumn::make('owner_unit')
                    ->label(__('hub.applications.fields.owner_unit'))
                    ->placeholder('-'),
                TextColumn::make('inherit_access')
                    ->label(__('hub.applications.fields.access'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state
                        ? __('hub.applications.access_inherited')
                        : __('hub.applications.access_own'))
                    ->color(fn (bool $state): string => $state ? 'gray' : 'warning'),
                ToggleColumn::make('is_active')
                    ->label(__('hub.applications.fields.is_active'))
                    ->updateStateUsing(function (Application $record, bool $state): bool {
                        app(UpdateApplication::class)(CurrentUser::get(), $record, new ApplicationData(
                            name: $record->name,
                            url: $record->url,
                            description: $record->description,
                            ownerUnit: $record->owner_unit,
                            isActive: $state,
                        ));

                        return $state;
                    }),
                ToggleColumn::make('health_check_enabled')
                    ->label(__('hub.health.column'))
                    ->tooltip(__('hub.health.column_help'))
                    ->visible(fn (): bool => CurrentUser::get()->isAdministrator())
                    ->disabled(fn (Application $record): bool => ! $record->health_check_enabled && $record->effectiveAccess()->isOfficeOnly())
                    ->updateStateUsing(function (Application $record, bool $state): bool {
                        try {
                            app(SetApplicationHealthCheck::class)(CurrentUser::get(), $record, $state);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->validator->errors()->first())->send();

                            return $record->health_check_enabled;
                        }

                        return $state;
                    }),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data): Model => app(CreateApplication::class)(
                        CurrentUser::get(),
                        $this->service(),
                        ApplicationData::fromArray($data),
                    )),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Application $record, array $data): Model => app(UpdateApplication::class)(
                        CurrentUser::get(),
                        $record,
                        ApplicationData::fromArray($data),
                    )),
                DeleteAction::make()
                    ->using(function (Application $record): bool {
                        app(DeleteApplication::class)(CurrentUser::get(), $record);

                        return true;
                    }),
            ]);
    }

    /**
     * @param  array<int|string>  $order
     */
    #[Exposed]
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if (! $this->getTable()->isReorderable()) {
            return;
        }

        app(ReorderApplications::class)(
            CurrentUser::get(),
            $this->service(),
            array_map(intval(...), array_values($order)),
        );
    }

    private function service(): Service
    {
        /** @var Service $service */
        $service = $this->getOwnerRecord();

        return $service;
    }
}
