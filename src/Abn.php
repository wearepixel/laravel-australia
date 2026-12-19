<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Wearepixel\Australia\Concerns\ChecksDigits;

/**
 * Australian Business Number.
 *
 * @see https://abr.business.gov.au/Help/AbnFormat
 */
final class Abn
{
    use ChecksDigits;

    private const array WEIGHTS = [10, 1, 3, 5, 7, 9, 11, 13, 15, 17, 19];

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);

        if ($digits === null || strlen($digits) !== 11 || $digits[0] === '0') {
            return false;
        }

        $digits[0] = (string) ((int) $digits[0] - 1);

        return self::weightedSum($digits, self::WEIGHTS) % 89 === 0;
    }

    /**
     * @return ?string The ABN as 51 824 753 556, or null when it is not a valid ABN.
     */
    public static function format(mixed $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        return (string) preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{3})$/', '$1 $2 $3 $4', (string) self::normalise($value));
    }
}
