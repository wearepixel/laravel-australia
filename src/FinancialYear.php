<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use DateTimeInterface;

/**
 * The Australian financial year, 1 July to 30 June.
 */
final readonly class FinancialYear extends ReportingYear
{
    protected const int FIRST_MONTH = 7;

    /**
     * The BAS quarter a date falls in: 1 for July to September, through to 4 for April to June.
     */
    public static function quarterOf(DateTimeInterface $date): int
    {
        return intdiv(((int) $date->format('n') + 5) % 12, 3) + 1;
    }
}
