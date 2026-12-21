<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Wearepixel\Australia\Concerns\ChecksDigits;

/**
 * Tax File Number. Individuals have nine digits; some older business TFNs have eight.
 */
final class Tfn
{
    use ChecksDigits;

    private const array WEIGHTS = [1, 4, 3, 7, 5, 8, 6, 9, 10];

    /**
     * The ATO does not publish the check for the eight-digit TFNs it issued before 1988, and two
     * versions are in circulation: the first eight weights above, and this set. A number passing either is accepted.
     */
    private const array EIGHT_DIGIT_WEIGHTS = [10, 7, 8, 4, 6, 3, 5, 1];

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);

        if ($digits === null || (int) $digits === 0 || ! in_array(strlen($digits), [8, 9], true)) {
            return false;
        }

        if (self::weightedSum($digits, array_slice(self::WEIGHTS, 0, strlen($digits))) % 11 === 0) {
            return true;
        }

        return strlen($digits) === 8 && self::weightedSum($digits, self::EIGHT_DIGIT_WEIGHTS) % 11 === 0;
    }

    /**
     * @return ?string The TFN as 123 456 782, or null when it is not a valid TFN.
     */
    public static function format(mixed $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        return trim(chunk_split((string) self::normalise($value), 3, ' '));
    }
}
