<?php

namespace App\Modules\Hub\Access;

/**
 * Satu aturan akses. Aturan baru (misalnya "hanya jam kerja") cukup ditambah
 * sebagai kelas baru dan didaftarkan di HubServiceProvider.
 */
interface AccessRule
{
    public function check(AccessContext $context): AccessDecision;
}
