<?php

namespace App\Modules\Hub\Data;

/**
 * Data pegawai yang dikelola administrator. Tanpa sandi: pegawai masuk lewat
 * Google (S2).
 */
final readonly class UserData
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public string $name,
        public string $email,
        public ?string $nip = null,
        public ?int $unitId = null,
        public bool $isActive = true,
        public array $roles = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data  state form Filament
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: trim((string) $data['name']),
            email: mb_strtolower(trim((string) $data['email'])),
            nip: filled($data['nip'] ?? null) ? preg_replace('/\D/', '', (string) $data['nip']) : null,
            unitId: filled($data['unit_id'] ?? null) ? (int) $data['unit_id'] : null,
            isActive: (bool) ($data['is_active'] ?? true),
            roles: array_values(array_map(strval(...), (array) ($data['roles'] ?? []))),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'nip' => $this->nip,
            'unit_id' => $this->unitId,
            'is_active' => $this->isActive,
        ];
    }
}
