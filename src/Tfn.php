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

    private const array WEIGHTS = [
        9 => [1, 4, 3, 7, 5, 8, 6, 9, 10],
        8 => [10, 7, 8, 4, 6, 3, 5, 1],
    ];

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);
        $weights = self::WEIGHTS[strlen((string) $digits)] ?? null;

        if ($digits === null || $weights === null || (int) $digits === 0) {
            return false;
        }

        return self::weightedSum($digits, $weights) % 11 === 0;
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
