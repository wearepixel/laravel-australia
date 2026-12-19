<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

final class Mobile
{
    public static function isValid(mixed $value): bool
    {
        return self::normalise($value) !== null;
    }

    /**
     * @return ?string E.164 (+61412345678), or null when the input is not an Australian mobile number.
     */
    public static function normalise(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $digits = (string) preg_replace('/[\s().\-]/', '', (string) $value);

        if (preg_match('/^(?:\+?61|0)(4\d{8})$/', $digits, $matches) !== 1) {
            return null;
        }

        return '+61'.$matches[1];
    }

    /**
     * @return ?string The number as it is written locally, 0412 345 678.
     */
    public static function format(mixed $value): ?string
    {
        $normalised = self::normalise($value);

        if ($normalised === null) {
            return null;
        }

        return (string) preg_replace('/^\+61(\d{3})(\d{3})(\d{3})$/', '0$1 $2 $3', $normalised);
    }
}
