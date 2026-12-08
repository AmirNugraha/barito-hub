<?php

namespace App\Modules\Hub\Enums;

/**
 * Asal kunjungan, dibaca dari parameter ?src= dan disimpan di sesi.
 */
enum ClickSource: string
{
    case Web = 'web';
    case WordPress = 'wordpress';
    case Qr = 'qr';
    case Direct = 'direct';

    /**
     * Sumber yang boleh dikirim lewat ?src=.
     *
     * @return list<self>
     */
    public static function fromQuery(): array
    {
        return [self::WordPress, self::Qr, self::Web];
    }
}
