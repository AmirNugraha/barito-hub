<?php

namespace App\Modules\Hub\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AnnouncementLevel: string implements HasColor, HasLabel
{
    case Info = 'info';
    case Warning = 'warning';
    case Danger = 'danger';

    public function getLabel(): string
    {
        return __('hub.announcement_levels.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Info => 'info',
            self::Warning => 'warning',
            self::Danger => 'danger',
        };
    }
}
