<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Wearepixel\Australia\Concerns\ChecksDigits;

/**
 * Australian Company Number.
 *
 * @see https://asic.gov.au/for-business/registering-a-company/steps-to-register-a-company/australian-company-numbers/australian-company-number-digit-check/
 */
final class Acn
{
    use ChecksDigits;

    private const array WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 1];

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);

        if ($digits === null || strlen($digits) !== 9) {
            return false;
        }

        $checkDigit = (10 - self::weightedSum($digits, self::WEIGHTS) % 10) % 10;

        return $checkDigit === (int) $digits[8];
    }

    /**
     * @return ?string The ACN as 004 085 616, or null when it is not a valid ACN.
     */
    public static function format(mixed $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        return (string) preg_replace('/^(\d{3})(\d{3})(\d{3})$/', '$1 $2 $3', (string) self::normalise($value));
    }
}
