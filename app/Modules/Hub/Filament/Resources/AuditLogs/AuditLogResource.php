<?php

namespace App\Modules\Hub\Filament\Resources\AuditLogs;

use App\Modules\Hub\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Log audit (activity_log): perubahan layanan, aplikasi, pengguna, unit, dan
 * pengaturan. Baca saja dan khusus administrator.
 */
class AuditLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 91;

    protected static ?string $slug = 'log-audit';

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAuditLog');
    }

    public static function canView(Model $record): bool
    {
        return Gate::allows('viewAuditLog');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('hub.audit.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.audit.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('hub.audit.nav');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.system');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->label(__('hub.audit.fields.created_at'))->dateTime('d M Y H:i:s'),
            TextEntry::make('log_name')->label(__('hub.audit.fields.log_name'))->badge(),
            TextEntry::make('event')->label(__('hub.audit.fields.event'))->placeholder('-'),
            TextEntry::make('description')->label(__('hub.audit.fields.description')),
            TextEntry::make('subject_label')
                ->label(__('hub.audit.fields.subject'))
                ->state(fn (Activity $record): string => self::subjectLabel($record)),
            TextEntry::make('causer.name')->label(__('hub.audit.fields.causer'))->placeholder(__('hub.audit.system')),
            KeyValueEntry::make('old_values')
                ->label(__('hub.audit.fields.old'))
                ->state(fn (Activity $record): array => self::flatten($record->properties?->get('old'))),
            KeyValueEntry::make('new_values')
                ->label(__('hub.audit.fields.new'))
                ->state(fn (Activity $record): array => self::flatten($record->properties?->get('attributes'))),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('causer'))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('hub.audit.fields.created_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label(__('hub.audit.fields.log_name'))
                    ->badge(),
                TextColumn::make('event')
                    ->label(__('hub.audit.fields.event'))
                    ->placeholder('-'),
                TextColumn::make('subject_label')
                    ->label(__('hub.audit.fields.subject'))
                    ->state(fn (Activity $record): string => self::subjectLabel($record)),
                TextColumn::make('causer.name')
                    ->label(__('hub.audit.fields.causer'))
                    ->placeholder(__('hub.audit.system')),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label(__('hub.audit.fields.log_name'))
                    ->options(fn (): array => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->filter()->all()),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label(__('hub.audit.fields.from')),
                        DatePicker::make('until')->label(__('hub.audit.fields.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }

    private static function subjectLabel(Activity $record): string
    {
        if ($record->subject_type === null) {
            return '-';
        }

        return class_basename($record->subject_type).' #'.$record->subject_id;
    }

    /**
     * @return array<string, string>
     */
    private static function flatten(mixed $values): array
    {
        if (! is_iterable($values)) {
            return [];
        }

        $result = [];

        foreach ($values as $key => $value) {
            $result[(string) $key] = is_string($value)
                ? $value
                : (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $result;
    }
}
