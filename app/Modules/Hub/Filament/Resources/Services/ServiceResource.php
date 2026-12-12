<?php

namespace App\Modules\Hub\Filament\Resources\Services;

use App\Modules\Hub\Filament\Resources\Services\Pages\CreateService;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditService;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditServiceAccess;
use App\Modules\Hub\Filament\Resources\Services\Pages\ListServices;
use App\Modules\Hub\Filament\Resources\Services\RelationManagers\ApplicationsRelationManager;
use App\Modules\Hub\Filament\Resources\Services\Schemas\ServiceForm;
use App\Modules\Hub\Filament\Resources\Services\Tables\ServicesTable;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Service;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Menu Layanan di /admin. Administrator melihat semua layanan; operator
 * layanan hanya layanan yang ditugaskan kepadanya (AC06).
 */
class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('hub.services.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.services.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.catalog');
    }

    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
    }

    /**
     * @return Builder<Service>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Service> $query */
        $query = parent::getEloquentQuery();

        if (! CurrentUser::isAdministrator()) {
            $query->assignedTo(CurrentUser::get());
        }

        return $query;
    }

    /**
     * Rekaman dicari tanpa batasan penugasan agar layanan milik operator lain
     * ditolak Policy dengan 403, bukan disembunyikan sebagai 404.
     *
     * @return Builder<Service>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return Service::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [
            ApplicationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
            'access' => EditServiceAccess::route('/{record}/aturan-akses'),
        ];
    }
}
