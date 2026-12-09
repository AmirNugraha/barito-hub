<?php

namespace App\Modules\Hub\Access\Rules;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Enums\AccessResult;
use App\Shared\Contracts\OfficeIpProvider;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Aplikasi "hanya jaringan kantor" hanya terbuka bila IP pengguna cocok dengan
 * salah satu rentang dari semua sumber IP kantor (manual, sementara, DDNS).
 */
final class OfficeNetworkRule implements AccessRule
{
    /**
     * @param  iterable<OfficeIpProvider>  $providers
     */
    public function __construct(private readonly iterable $providers) {}

    public function check(AccessContext $context): AccessDecision
    {
        if (! $context->rules->isOfficeOnly()) {
            return AccessDecision::allow();
        }

        if ($context->ip !== null && $context->ip !== '' && IpUtils::checkIp($context->ip, $this->networks())) {
            return AccessDecision::allow();
        }

        return AccessDecision::deny(AccessResult::OutsideOffice);
    }

    /**
     * @return list<string>
     */
    private function networks(): array
    {
        $networks = [];

        foreach ($this->providers as $provider) {
            array_push($networks, ...$provider->networks());
        }

        return array_values(array_unique($networks));
    }
}
