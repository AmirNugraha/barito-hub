<?php

namespace App\Modules\Hub\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Avatar inisial yang dibuat di server (SVG data URI). Pengganti
 * UiAvatarsProvider bawaan Filament, yang mengirim nama pegawai ke
 * ui-avatars.com (UU PDP, CSP 'self').
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $name = Str::of(Filament::getNameForDefaultAvatar($record))->trim()->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#047857"/>'
            .'<text x="50%%" y="50%%" dy=".35em" text-anchor="middle" font-family="sans-serif" font-size="26" fill="#ffffff">%s</text>'
            .'</svg>',
            htmlspecialchars($name === '' ? '?' : $name, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
