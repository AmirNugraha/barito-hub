<?php

namespace App\Modules\Hub\Enums;

use Filament\Support\Contracts\HasLabel;

enum NetworkScope: string implements HasLabel
{
    case Anywhere = 'anywhere';
    case OfficeOnly = 'office_only';

    public function getLabel(): string
    {
        return __('hub.network_scopes.'.$this->value);
    }
}
