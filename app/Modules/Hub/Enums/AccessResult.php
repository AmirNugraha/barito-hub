<?php

namespace App\Modules\Hub\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Hasil pemeriksaan akses /go/{slug}, disimpan di click_logs.result.
 * unit_denied dan unavailable adalah tambahan atas Model data v1.4 (ADR 0003).
 */
enum AccessResult: string implements HasColor, HasLabel
{
    case Allowed = 'allowed';
    case NeedLogin = 'need_login';
    case NotRegistered = 'not_registered';
    case RoleDenied = 'role_denied';
    case UnitDenied = 'unit_denied';
    case OutsideOffice = 'outside_office';
    case Unavailable = 'unavailable';

    public function allowed(): bool
    {
        return $this === self::Allowed;
    }

    public function getLabel(): string
    {
        return __('access.result_labels.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Allowed => 'success',
            self::NeedLogin => 'info',
            self::Unavailable => 'gray',
            default => 'danger',
        };
    }
}
