<?php

namespace App\Shared\Contracts;

/**
 * Sumber rentang IP jaringan kantor (CIDR atau IP tunggal). Implementasi bisa
 * diganti bila kelak kantor punya IP statis atau VPN.
 */
interface OfficeIpProvider
{
    /**
     * @return list<string>
     */
    public function networks(): array;
}
