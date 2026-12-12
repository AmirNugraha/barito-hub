<?php

namespace App\Shared\Data;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

/**
 * Satu bulan laporan dalam zona waktu aplikasi (WITA).
 */
final readonly class ReportPeriod
{
    public function __construct(
        public int $year,
        public int $month,
    ) {
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2999) {
            throw new InvalidArgumentException('Periode laporan tidak valid.');
        }
    }

    /**
     * @param  string  $value  format YYYY-MM
     */
    public static function fromString(string $value): self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $match) !== 1) {
            throw new InvalidArgumentException('Periode laporan harus berformat YYYY-MM.');
        }

        return new self((int) $match[1], (int) $match[2]);
    }

    public static function current(): self
    {
        $now = self::now();

        return new self($now->year, $now->month);
    }

    public static function previous(): self
    {
        return self::current()->subMonths(1);
    }

    public function subMonths(int $months): self
    {
        $date = $this->start()->subMonthsNoOverflow($months);

        return new self($date->year, $date->month);
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year, $this->month, 1, 0, 0, 0, config('app.timezone'))->startOfMonth();
    }

    public function end(): CarbonImmutable
    {
        return $this->start()->endOfMonth();
    }

    public function key(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }

    public function label(): string
    {
        return $this->start()->locale('id')->translatedFormat('F Y');
    }

    public function isCurrent(): bool
    {
        return $this->key() === self::current()->key();
    }

    public function isFuture(): bool
    {
        return $this->start()->greaterThan(self::now());
    }

    public function contains(CarbonImmutable $moment): bool
    {
        return $moment->betweenIncluded($this->start(), $this->end());
    }

    private static function now(): CarbonImmutable
    {
        return CarbonImmutable::instance(Date::now())->setTimezone(config('app.timezone'));
    }
}
