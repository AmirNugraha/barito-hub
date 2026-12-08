<?php

namespace App\Modules\Hub\Filament\Resources\Services\Schemas;

use App\Modules\Hub\Enums\ServiceIcon;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Isi layanan. Bagian Pengelolaan dan Operator hanya tampil bagi
 * administrator; aturan akses ada di halaman tersendiri.
 */
class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('hub.services.sections.content'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('hub.services.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('icon')
                            ->label(__('hub.services.fields.icon'))
                            ->options(ServiceIcon::class)
                            ->default(ServiceIcon::Squares->value),
                        TextInput::make('slug')
                            ->label(__('hub.services.fields.slug'))
                            ->helperText(__('hub.services.fields.slug_help'))
                            ->alphaDash()
                            ->maxLength(100)
                            ->visible(fn (): bool => CurrentUser::isAdministrator()),
                        TextInput::make('short_description')
                            ->label(__('hub.services.fields.short_description'))
                            ->maxLength(160),
                        Textarea::make('description')
                            ->label(__('hub.services.fields.description'))
                            ->rows(5)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                        TagsInput::make('tags')
                            ->label(__('hub.services.fields.tags'))
                            ->helperText(__('hub.services.fields.tags_help'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('hub.services.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_name')
                            ->label(__('hub.services.fields.contact_name'))
                            ->maxLength(255),
                        TextInput::make('contact_phone')
                            ->label(__('hub.services.fields.contact_phone'))
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('service_hours')
                            ->label(__('hub.services.fields.service_hours'))
                            ->maxLength(255),
                        TextInput::make('guide_url')
                            ->label(__('hub.services.fields.guide_url'))
                            ->url()
                            ->maxLength(2048),
                    ]),
                Section::make(__('hub.services.sections.management'))
                    ->columns(3)
                    ->visible(fn (): bool => CurrentUser::isAdministrator())
                    ->schema([
                        Select::make('owner_unit_id')
                            ->label(__('hub.services.fields.owner_unit'))
                            ->options(fn (): array => Unit::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                            ->searchable(),
                        Toggle::make('is_active')
                            ->label(__('hub.services.fields.is_active'))
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label(__('hub.services.fields.is_featured'))
                            ->default(false),
                    ]),
                Section::make(__('hub.services.sections.operators'))
                    ->visible(fn (string $operation): bool => $operation === 'edit' && CurrentUser::isAdministrator())
                    ->schema([
                        Select::make('operator_ids')
                            ->label(__('hub.services.fields.operators'))
                            ->helperText(__('hub.services.fields.operators_help'))
                            ->multiple()
                            ->searchable()
                            ->options(fn (): array => User::query()
                                ->role(User::ROLE_SERVICE_OPERATOR)
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all()),
                    ]),
            ]);
    }
}
