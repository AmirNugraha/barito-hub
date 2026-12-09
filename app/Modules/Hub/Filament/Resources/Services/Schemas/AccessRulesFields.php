<?php

namespace App\Modules\Hub\Filament\Resources\Services\Schemas;

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Settings\AccessDefaultSettings;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;

/**
 * Isian aturan akses yang dipakai bersama oleh layanan dan aplikasi.
 */
final class AccessRulesFields
{
    /**
     * @return list<Component|Field>
     */
    public static function make(): array
    {
        return [
            Toggle::make('requires_login')
                ->label(__('hub.access.requires_login'))
                ->default(fn (): bool => app(AccessDefaultSettings::class)->requires_login),
            Select::make('network_scope')
                ->label(__('hub.access.network_scope'))
                ->options(NetworkScope::class)
                ->default(fn (): string => app(AccessDefaultSettings::class)->network_scope)
                ->required(),
            CheckboxList::make('allowed_roles')
                ->label(__('hub.access.allowed_roles'))
                ->helperText(__('hub.access.allowed_roles_help'))
                ->options(self::roleOptions())
                ->columns(2),
            CheckboxList::make('allowed_units')
                ->label(__('hub.access.allowed_units'))
                ->helperText(__('hub.access.allowed_units_help'))
                ->options(fn (): array => Unit::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                ->columns(2),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        $options = [];

        foreach (User::ROLES as $role) {
            $options[$role] = __('hub.roles.'.$role);
        }

        return $options;
    }
}
