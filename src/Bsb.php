<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Wearepixel\Australia\Concerns\ChecksDigits;

/**
 * Bank State Branch number. A BSB has no check digit, so this confirms the
 * shape only, not that a branch exists.
 */
final class Bsb
{
    use ChecksDigits;

    public static function isValid(mixed $value): bool
    {
        $digits = self::normalise($value);

        return $digits !== null && strlen($digits) === 6 && (int) $digits !== 0;
    }

    /**
     * @return ?string The BSB as 062-000, or null when it is not a BSB.
     */
    public static function format(mixed $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        $digits = (string) self::normalise($value);

        return substr($digits, 0, 3).'-'.substr($digits, 3);
    }
}
