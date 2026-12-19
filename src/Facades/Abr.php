<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Facades;

use Illuminate\Support\Facades\Facade;
use Wearepixel\Australia\Abr\AbrClient;

/**
 * @method static ?\Wearepixel\Australia\Abr\AbnDetails lookup(string $abn)
 *
 * @see AbrClient
 */
final class Abr extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AbrClient::class;
    }
}
