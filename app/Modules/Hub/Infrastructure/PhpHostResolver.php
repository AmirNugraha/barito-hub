<?php

namespace App\Modules\Hub\Infrastructure;

final class PhpHostResolver implements HostResolver
{
    public function resolve(string $host): array
    {
        $addresses = gethostbynamel($host);

        return $addresses === false ? [] : $addresses;
    }
}
