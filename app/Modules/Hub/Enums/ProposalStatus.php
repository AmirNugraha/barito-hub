<?php

namespace App\Modules\Hub\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Status usulan layanan: diajukan, lalu diterima atau ditolak administrator.
 */
enum ProposalStatus: string implements HasColor, HasLabel
{
    case Submitted = 'diajukan';
    case Accepted = 'diterima';
    case Rejected = 'ditolak';

    public function getLabel(): string
    {
        return __('proposals.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Submitted => 'warning',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }
}
