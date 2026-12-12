<?php

namespace App\Modules\Hub\Filament\Resources\Units;

use App\Modules\Hub\Filament\Resources\Units\Pages\CreateUnit;
use App\Modules\Hub\Filament\Resources\Units\Pages\EditUnit;
use App\Modules\Hub\Filament\Resources\Units\Pages\ListUnits;
use App\Modules\Hub\Filament\Resources\Units\Schemas\UnitForm;
use App\Modules\Hub\Filament\Resources\Units\Tables\UnitsTable;
use App\Shared\Models\Unit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Menu Unit kerja di /admin. Hak akses dijaga UnitPolicy (hanya administrator).
 */
class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('hub.units.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.units.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.organization');
    }

    public static function form(Schema $schema): Schema
    {
        return UnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnits::route('/'),
            'create' => CreateUnit::route('/create'),
            'edit' => EditUnit::route('/{record}/edit'),
        ];
    }
}
