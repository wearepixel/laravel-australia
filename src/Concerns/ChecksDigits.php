<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Concerns;

trait ChecksDigits
{
    /**
     * Spaces, hyphens and dots are how these numbers are written down, so they are dropped before checking.
     */
    public static function normalise(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $digits = (string) preg_replace('/[\s.\-]/', '', (string) $value);

        return ctype_digit($digits) ? $digits : null;
    }

    /**
     * @param  list<int>  $weights
     */
    private static function weightedSum(string $digits, array $weights): int
    {
        $sum = 0;

        foreach ($weights as $position => $weight) {
            $sum += (int) $digits[$position] * $weight;
        }

        return $sum;
    }
}
