<?php

namespace App\Modules\Hub\Data;

use App\Modules\Hub\Enums\NetworkScope;

/**
 * Aturan akses efektif sebuah layanan atau aplikasi. Pemeriksaannya dibangun
 * di S2 (rangkaian AccessRule); di S1 dipakai untuk penanda kartu dan
 * placeholder /go.
 */
final readonly class AccessRules
{
    /**
     * @param  list<string>  $allowedRoles  kosong = semua pegawai
     * @param  list<int>  $allowedUnits  kosong = semua unit
     */
    public function __construct(
        public bool $requiresLogin,
        public NetworkScope $networkScope,
        public array $allowedRoles = [],
        public array $allowedUnits = [],
    ) {}

    /**
     * Terbuka untuk siapa saja tanpa login, dari jaringan mana pun.
     */
    public function isPublic(): bool
    {
        return ! $this->requiresLogin
            && $this->networkScope === NetworkScope::Anywhere
            && $this->allowedRoles === []
            && $this->allowedUnits === [];
    }

    public function isOfficeOnly(): bool
    {
        return $this->networkScope === NetworkScope::OfficeOnly;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $scope = $data['network_scope'] ?? NetworkScope::Anywhere;

        return new self(
            requiresLogin: (bool) ($data['requires_login'] ?? true),
            networkScope: $scope instanceof NetworkScope ? $scope : NetworkScope::from((string) $scope),
            allowedRoles: array_values(array_map(strval(...), (array) ($data['allowed_roles'] ?? []))),
            allowedUnits: array_values(array_map(intval(...), (array) ($data['allowed_units'] ?? []))),
        );
    }

    /**
     * @return array{requires_login: bool, network_scope: string, allowed_roles: list<string>|null, allowed_units: list<int>|null}
     */
    public function toAttributes(): array
    {
        return [
            'requires_login' => $this->requiresLogin,
            'network_scope' => $this->networkScope->value,
            'allowed_roles' => $this->allowedRoles === [] ? null : $this->allowedRoles,
            'allowed_units' => $this->allowedUnits === [] ? null : $this->allowedUnits,
        ];
    }
}
