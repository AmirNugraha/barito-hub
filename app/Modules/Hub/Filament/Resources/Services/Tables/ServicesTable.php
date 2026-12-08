<?php

namespace App\Modules\Hub\Filament\Resources\Services\Tables;

use App\Modules\Hub\Actions\Services\DeleteService;
use App\Modules\Hub\Actions\Services\RestoreService;
use App\Modules\Hub\Actions\Services\SetServiceActive;
use App\Modules\Hub\Catalog\QrCodeLinks;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\QrCodeGenerator;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order', fn (): bool => CurrentUser::isAdministrator())
            ->columns([
                TextColumn::make('name')
                    ->label(__('hub.services.fields.name'))
                    ->description(fn (Service $record): ?string => $record->short_description)
                    ->searchable(),
                TextColumn::make('ownerUnit.code')
                    ->label(__('hub.services.fields.owner_unit'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('applications_count')
                    ->label(__('hub.services.fields.applications_count'))
                    ->counts('applications')
                    ->numeric(),
                IconColumn::make('requires_login')
                    ->label(__('hub.access.requires_login'))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)
                    ->falseIcon(Heroicon::OutlinedLockOpen),
                TextColumn::make('network_scope')
                    ->label(__('hub.access.network_scope'))
                    ->badge(),
                ToggleColumn::make('is_active')
                    ->label(__('hub.services.fields.is_active'))
                    ->disabled(fn (Service $record): bool => ! Gate::allows('delete', $record) || $record->trashed())
                    ->updateStateUsing(function (Service $record, bool $state): bool {
                        app(SetServiceActive::class)(CurrentUser::get(), $record, $state);

                        return $state;
                    }),
                TextColumn::make('deleted_at')
                    ->label(__('hub.services.fields.deleted_at'))
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('hub.services.fields.is_active')),
                TrashedFilter::make()
                    ->visible(fn (): bool => CurrentUser::isAdministrator()),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('access')
                        ->label(__('hub.access.nav'))
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->url(fn (Service $record): string => ServiceResource::getUrl('access', ['record' => $record]))
                        ->visible(fn (Service $record): bool => Gate::allows('manageAccess', $record) && ! $record->trashed()),
                    self::qrAction('png'),
                    self::qrAction('svg'),
                    DeleteAction::make()
                        ->using(function (Service $record): bool {
                            app(DeleteService::class)(CurrentUser::get(), $record);

                            return true;
                        }),
                    RestoreAction::make()
                        ->using(function (Service $record): bool {
                            app(RestoreService::class)(CurrentUser::get(), $record);

                            return true;
                        }),
                ]),
            ]);
    }

    public static function qrAction(string $format): Action
    {
        return Action::make('qr_'.$format)
            ->label(__('hub.services.qr.'.$format))
            ->icon(Heroicon::OutlinedQrCode)
            ->visible(fn (Service $record): bool => ! $record->trashed() && Gate::allows('update', $record))
            ->action(function (Service $record) use ($format): StreamedResponse {
                abort_unless(Gate::allows('update', $record), 403);

                $generator = app(QrCodeGenerator::class);
                $content = $format === 'png'
                    ? $generator->png(QrCodeLinks::service($record->slug))
                    : $generator->svg(QrCodeLinks::service($record->slug));

                return response()->streamDownload(
                    function () use ($content): void {
                        echo $content;
                    },
                    QrCodeLinks::filename($record->slug, $format),
                    ['Content-Type' => $format === 'png' ? 'image/png' : 'image/svg+xml'],
                );
            });
    }
}
