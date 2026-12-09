<?php

namespace App\Modules\Hub\Access;

/**
 * Menjalankan aturan akses berurutan dan berhenti pada penolakan pertama.
 * Urutan didaftarkan di HubServiceProvider: login, terdaftar, peran, unit,
 * jaringan (AC03).
 */
final class CheckServiceAccess
{
    /**
     * @param  iterable<AccessRule>  $rules
     */
    public function __construct(private readonly iterable $rules) {}

    public function __invoke(AccessContext $context): AccessDecision
    {
        foreach ($this->rules as $rule) {
            $decision = $rule->check($context);

            if ($decision->denied()) {
                return $decision;
            }
        }

        return AccessDecision::allow();
    }
}
