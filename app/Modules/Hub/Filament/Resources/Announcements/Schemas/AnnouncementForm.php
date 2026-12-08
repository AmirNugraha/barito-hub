<?php

namespace App\Modules\Hub\Filament\Resources\Announcements\Schemas;

use App\Modules\Hub\Enums\AnnouncementLevel;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Service;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        $isAdministrator = CurrentUser::isAdministrator();

        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')
                    ->label(__('hub.announcements.fields.title'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label(__('hub.announcements.fields.body'))
                    ->rows(3)
                    ->maxLength(2000)
                    ->columnSpanFull(),
                Select::make('service_id')
                    ->label(__('hub.announcements.fields.service'))
                    ->helperText($isAdministrator ? __('hub.announcements.fields.service_help') : null)
                    ->placeholder(__('hub.announcements.fields.general'))
                    ->options(function () use ($isAdministrator): array {
                        $query = Service::query()->orderBy('sort_order');

                        if (! $isAdministrator) {
                            $query->assignedTo(CurrentUser::get());
                        }

                        return $query->pluck('name', 'id')->all();
                    })
                    ->required(! $isAdministrator)
                    ->searchable(),
                Select::make('level')
                    ->label(__('hub.announcements.fields.level'))
                    ->options(AnnouncementLevel::class)
                    ->default(AnnouncementLevel::Info->value)
                    ->required(),
                DateTimePicker::make('starts_at')
                    ->label(__('hub.announcements.fields.starts_at'))
                    ->seconds(false),
                DateTimePicker::make('ends_at')
                    ->label(__('hub.announcements.fields.ends_at'))
                    ->seconds(false)
                    ->after('starts_at'),
                Toggle::make('is_active')
                    ->label(__('hub.announcements.fields.is_active'))
                    ->default(true),
            ]);
    }
}
