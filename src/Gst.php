<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

/**
 * Goods and Services Tax at the flat 10% rate. Amounts are dollars, rounded to the cent.
 */
final class Gst
{
    public const float RATE = 0.10;

    /**
     * The GST to add to a GST-exclusive amount: 100.00 gives 10.00.
     */
    public static function on(float $exclusive): float
    {
        return round($exclusive * self::RATE, 2);
    }

    /**
     * The GST inside a GST-inclusive amount: 110.00 gives 10.00.
     */
    public static function included(float $inclusive): float
    {
        return round($inclusive / 11, 2);
    }

    public static function add(float $exclusive): float
    {
        return round($exclusive + self::on($exclusive), 2);
    }

    public static function remove(float $inclusive): float
    {
        return round($inclusive - self::included($inclusive), 2);
    }
}
