<?php

namespace App\Modules\Hub\Catalog;

use App\Modules\Hub\Enums\ClickSource;
use Illuminate\Contracts\Session\Session;

/**
 * Sumber kunjungan yang disimpan di sesi (?src=wordpress atau ?src=qr), agar
 * klik berikutnya tercatat dengan sumber yang benar.
 */
final class VisitSource
{
    public const SESSION_KEY = 'hub.visit_source';

    public function __construct(private readonly Session $session) {}

    public function remember(?string $value): void
    {
        $source = ClickSource::tryFrom((string) $value);

        if ($source !== null && in_array($source, ClickSource::fromQuery(), true)) {
            $this->session->put(self::SESSION_KEY, $source->value);
        }
    }

    public function current(): ClickSource
    {
        return ClickSource::tryFrom((string) $this->session->get(self::SESSION_KEY)) ?? ClickSource::Direct;
    }
}
