<?php

namespace App\Modules\Hub\Filament\Resources\Announcements;

use App\Modules\Hub\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Modules\Hub\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Modules\Hub\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Modules\Hub\Filament\Resources\Announcements\Schemas\AnnouncementForm;
use App\Modules\Hub\Filament\Resources\Announcements\Tables\AnnouncementsTable;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\Service;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Menu Pengumuman. Operator hanya melihat pengumuman layanan yang
 * ditugaskan kepadanya; pengumuman umum khusus administrator.
 */
class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('hub.announcements.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.announcements.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.catalog');
    }

    public static function form(Schema $schema): Schema
    {
        return AnnouncementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnnouncementsTable::configure($table);
    }

    /**
     * @return Builder<Announcement>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Announcement> $query */
        $query = parent::getEloquentQuery();

        if (! CurrentUser::isAdministrator()) {
            $query->whereIn('service_id', Service::query()->assignedTo(CurrentUser::get())->select('services.id'));
        }

        return $query;
    }

    /**
     * @return Builder<Announcement>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return Announcement::query();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
