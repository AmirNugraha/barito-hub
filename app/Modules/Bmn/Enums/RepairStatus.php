<?php

namespace App\Modules\Bmn\Enums;

/**
 * Tahap perbaikan; hanya maju: dilaporkan -> dikerjakan -> selesai atau
 * tidak_bisa_diperbaiki (ADR 0006).
 */
enum RepairStatus: string
{
    case Reported = 'dilaporkan';
    case InProgress = 'dikerjakan';
    case Finished = 'selesai';
    case Unrepairable = 'tidak_bisa_diperbaiki';

    public function label(): string
    {
        return __('bmn.repair_status.'.$this->value);
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Reported, self::InProgress], true);
    }

    public function canMoveTo(self $next): bool
    {
        return match ($this) {
            self::Reported => $next !== self::Reported,
            self::InProgress => ! $next->isOpen(),
            self::Finished, self::Unrepairable => false,
        };
    }
}
