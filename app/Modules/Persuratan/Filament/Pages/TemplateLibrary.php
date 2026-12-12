<?php

namespace App\Modules\Persuratan\Filament\Pages;

use App\Modules\Persuratan\Models\Template;
use App\Shared\Support\SignedLink;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Pustaka template untuk semua pegawai aktif (AC09): hanya template aktif
 * dengan versi aktif, dan hanya versi aktif yang bisa diunduh.
 */
class TemplateLibrary extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pustaka';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Template::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.library');
    }

    public static function getNavigationLabel(): string
    {
        return __('persuratan.library.nav');
    }

    public function getTitle(): string
    {
        return __('persuratan.library.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('persuratan.library.description')),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Template::query()
                ->where('is_active', true)
                ->whereNotNull('current_version_id')
                ->with(['category', 'currentVersion']))
            ->defaultSort('title')
            ->columns([
                TextColumn::make('category.name')->label(__('persuratan.library.category'))->sortable(),
                TextColumn::make('title')->label(__('persuratan.library.template'))->searchable()->sortable()
                    ->description(fn (Template $record): ?string => $record->description),
                TextColumn::make('currentVersion.version')->label(__('persuratan.library.version'))->prefix('v'),
                TextColumn::make('currentVersion.created_at')->label(__('persuratan.library.updated'))->dateTime('d-m-Y'),
            ])
            ->filters([
                SelectFilter::make('category_id')->label(__('persuratan.library.category'))->relationship('category', 'name'),
            ])
            ->recordActions([
                Action::make('download')
                    ->label(__('persuratan.library.download'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (Template $record): string => SignedLink::route('persuratan.templates.download', ['template' => $record->public_id])),
            ])
            ->emptyStateHeading(__('persuratan.library.empty'));
    }
}
