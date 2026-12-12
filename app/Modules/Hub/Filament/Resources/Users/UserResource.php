<?php

namespace App\Modules\Hub\Filament\Resources\Users;

use App\Modules\Hub\Filament\Resources\Users\Pages\CreateUser;
use App\Modules\Hub\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Hub\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Hub\Filament\Resources\Users\Schemas\UserForm;
use App\Modules\Hub\Filament\Resources\Users\Tables\UsersTable;
use App\Shared\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Menu Pengguna (pegawai terdaftar). Hanya administrator, dijaga UserPolicy.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 20;

    public static function getModelLabel(): string
    {
        return __('hub.users.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('hub.users.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.organization');
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
