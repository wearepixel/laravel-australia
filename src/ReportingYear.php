<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use DateTimeInterface;

/**
 * A twelve-month reporting year that spans two calendar years, identified by the calendar year it starts in.
 */
abstract readonly class ReportingYear
{
    /** The month the year starts on the first of. */
    protected const int FIRST_MONTH = 1;

    final private function __construct(public int $startYear) {}

    public static function starting(int $startYear): static
    {
        return new static($startYear);
    }

    /**
     * @param  int  $endYear  The calendar year it ends in, which is how the year is usually spoken of: "FY27".
     */
    public static function ending(int $endYear): static
    {
        return new static($endYear - 1);
    }

    public static function containing(DateTimeInterface $date): static
    {
        $year = (int) $date->format('Y');

        return new static((int) $date->format('n') >= static::FIRST_MONTH ? $year : $year - 1);
    }

    public static function current(): static
    {
        return static::containing(CarbonImmutable::now(config('australia.timezone', 'Australia/Sydney')));
    }

    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::create($this->startYear, static::FIRST_MONTH, 1, 0, 0, 0, config('australia.timezone', 'Australia/Sydney'));
    }

    public function endsOn(): CarbonImmutable
    {
        return $this->startsOn()->addYear()->subDay()->endOfDay();
    }

    public function period(): CarbonPeriodImmutable
    {
        return CarbonPeriodImmutable::create($this->startsOn(), $this->endsOn());
    }

    public function contains(DateTimeInterface $date): bool
    {
        return static::containing($date)->startYear === $this->startYear;
    }

    public function previous(): static
    {
        return new static($this->startYear - 1);
    }

    public function next(): static
    {
        return new static($this->startYear + 1);
    }

    public function is(self $other): bool
    {
        return $other instanceof static && $other->startYear === $this->startYear;
    }

    /**
     * @return string The two calendar years it spans, as 2026-27.
     */
    public function label(): string
    {
        return sprintf('%d-%s', $this->startYear, substr((string) ($this->startYear + 1), -2));
    }
}
