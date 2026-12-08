<?php

namespace App\Modules\Hub\Filament\Resources\Announcements\Tables;

use App\Modules\Hub\Actions\Announcements\DeleteAnnouncement;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Announcement;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('hub.announcements.fields.title'))
                    ->searchable(),
                TextColumn::make('service.name')
                    ->label(__('hub.announcements.fields.service'))
                    ->placeholder(__('hub.announcements.fields.general')),
                TextColumn::make('level')
                    ->label(__('hub.announcements.fields.level'))
                    ->badge(),
                TextColumn::make('starts_at')
                    ->label(__('hub.announcements.fields.starts_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
                TextColumn::make('ends_at')
                    ->label(__('hub.announcements.fields.ends_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label(__('hub.announcements.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('hub.announcements.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (Announcement $record): bool {
                        app(DeleteAnnouncement::class)(CurrentUser::get(), $record);

                        return true;
                    }),
            ]);
    }
}
