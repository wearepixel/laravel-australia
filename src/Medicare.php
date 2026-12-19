<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Wearepixel\Australia\Concerns\ChecksDigits;

/**
 * Medicare card number: eight digits, a check digit and the card's issue
 * number, optionally followed by the person's reference number on the card.
 */
final class Medicare
{
    use ChecksDigits;

    private const array WEIGHTS = [1, 3, 7, 9, 1, 3, 7, 9];

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);

        if ($digits === null || ! in_array(strlen($digits), [10, 11], true)) {
            return false;
        }

        if ($digits[0] < '2' || $digits[0] > '6') {
            return false;
        }

        return self::weightedSum($digits, self::WEIGHTS) % 10 === (int) $digits[8];
    }

    /**
     * @return ?string The card number as 2123 45670 1, or null when it is not a valid Medicare number.
     */
    public static function format(mixed $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        $digits = (string) self::normalise($value);

        return rtrim(substr($digits, 0, 4).' '.substr($digits, 4, 5).' '.substr($digits, 9, 1).' '.substr($digits, 10));
    }
}
