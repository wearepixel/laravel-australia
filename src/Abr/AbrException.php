<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Abr;

use RuntimeException;
use Throwable;

final class AbrException extends RuntimeException
{
    /** True when the register could not be reached, as opposed to the app being misconfigured. */
    public bool $registerUnavailable = false;

    public static function missingGuid(): self
    {
        return new self('No ABR GUID is configured. Register for one at https://abr.business.gov.au/Tools/WebServices and set ABR_GUID.');
    }

    public static function rejectedGuid(string $message): self
    {
        return new self("The Australian Business Register rejected the configured GUID: {$message}");
    }

    public static function unexpectedResponse(int $status): self
    {
        return new self("The Australian Business Register gave a response that could not be read (HTTP {$status}). Check the GUID is still registered and that this server is not being blocked.");
    }

    public static function unavailable(?Throwable $previous = null, ?int $status = null): self
    {
        $exception = new self(
            'The Australian Business Register could not be reached'.($status !== null ? " (HTTP {$status})." : '.'),
            previous: $previous,
        );

        $exception->registerUnavailable = true;

        return $exception;
    }
}
