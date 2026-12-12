<?php

namespace App\Shared\Support;

use App\Shared\Models\User;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Cakupan unit yang boleh dilihat seorang pengguna di dashboard dan laporan
 * lintas seksi (AC18): administrator dan pimpinan di unit "melihat semua
 * seksi" melihat semua unit; pimpinan lain (kepala seksi atau subbagian) hanya
 * unitnya sendiri; selain itu tidak melihat apa pun.
 */
final readonly class UnitScope
{
    /**
     * @param  list<int>  $unitIds
     */
    private function __construct(
        private bool $all,
        private array $unitIds,
    ) {}

    public static function for(User $user): self
    {
        if ($user->isAdministrator()) {
            return self::all();
        }

        if (! $user->isLeader() || $user->unit_id === null) {
            return self::none();
        }

        if ($user->unit?->sees_all_units === true) {
            return self::all();
        }

        return self::units($user->unit_id);
    }

    public static function all(): self
    {
        return new self(true, []);
    }

    public static function none(): self
    {
        return new self(false, []);
    }

    public static function units(int ...$unitIds): self
    {
        return new self(false, array_values(array_unique($unitIds)));
    }

    public function isAll(): bool
    {
        return $this->all;
    }

    public function isEmpty(): bool
    {
        return ! $this->all && $this->unitIds === [];
    }

    /**
     * @return list<int> kosong bila cakupannya semua unit
     */
    public function unitIds(): array
    {
        return $this->unitIds;
    }

    public function allows(?int $unitId): bool
    {
        return $this->all || ($unitId !== null && in_array($unitId, $this->unitIds, true));
    }

    /**
     * Menyempitkan cakupan ke satu unit (filter dashboard). Unit di luar
     * cakupan diabaikan, sehingga filter yang dipaksa dari klien tidak
     * membuka data seksi lain.
     */
    public function narrow(?int $unitId): self
    {
        return $unitId !== null && $this->allows($unitId) ? self::units($unitId) : $this;
    }

    /**
     * Query scope: membatasi kueri ke unit dalam cakupan lewat kolom unit.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public function apply(Builder $query, string $column): Builder
    {
        if ($this->all) {
            return $query;
        }

        if ($this->unitIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $this->unitIds);
    }
}
