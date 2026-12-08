<?php

namespace App\Modules\Hub\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Pilihan ikon kartu layanan (komponen blade-heroicons, varian outline).
 */
enum ServiceIcon: string implements HasLabel
{
    case Envelope = 'envelope';
    case Banknotes = 'banknotes';
    case UserGroup = 'user-group';
    case ComputerDesktop = 'computer-desktop';
    case ShoppingCart = 'shopping-cart';
    case GlobeAsiaAustralia = 'globe-asia-australia';
    case DocumentText = 'document-text';
    case ChartBar = 'chart-bar';
    case MapPin = 'map-pin';
    case AcademicCap = 'academic-cap';
    case Calendar = 'calendar-days';
    case Folder = 'folder';
    case Cog = 'cog-6-tooth';
    case Squares = 'squares-2x2';

    public function getLabel(): string
    {
        return __('hub.service_icons.'.$this->value);
    }

    public function component(): string
    {
        return 'heroicon-o-'.$this->value;
    }

    public static function componentFor(?string $value): string
    {
        return (self::tryFrom((string) $value) ?? self::Squares)->component();
    }
}
