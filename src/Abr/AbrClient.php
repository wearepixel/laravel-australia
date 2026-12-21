<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Abr;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Wearepixel\Australia\Abn;

/**
 * Looks an ABN up on the Australian Business Register's free JSON service.
 *
 * @see https://abr.business.gov.au/json/
 */
class AbrClient
{
    private const string ENDPOINT = 'https://abr.business.gov.au/json/AbnDetails.aspx';

    private const string NOT_FOUND = 'not-found';

    /** Short, so a newly issued ABN is found soon after, but long enough that guessing ABNs does not hit the register each time. */
    private const int NOT_FOUND_MINUTES = 10;

    /**
     * @param  array{guid?: ?string, timeout?: int, cache_hours?: int}  $config
     */
    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly array $config,
    ) {}

    /**
     * @return ?AbnDetails Null when the ABN is not valid or the register holds nothing against it.
     *
     * @throws AbrException When the register cannot be reached or does not accept the configured GUID.
     */
    public function lookup(string $abn): ?AbnDetails
    {
        if (! Abn::isValid($abn)) {
            return null;
        }

        $abn = (string) Abn::normalise($abn);
        $cacheKey = "australia:abr:{$abn}";

        $cached = $this->cache->get($cacheKey);

        if ($cached === self::NOT_FOUND) {
            return null;
        }

        if (is_array($cached)) {
            return AbnDetails::fromArray($cached);
        }

        $details = $this->fetch($abn);

        $details === null
            ? $this->cache->put($cacheKey, self::NOT_FOUND, now()->addMinutes(self::NOT_FOUND_MINUTES))
            : $this->cache->put($cacheKey, $details->toArray(), now()->addHours($this->config['cache_hours'] ?? 24));

        return $details;
    }

    private function fetch(string $abn): ?AbnDetails
    {
        $guid = (string) ($this->config['guid'] ?? '');

        if ($guid === '') {
            throw AbrException::missingGuid();
        }

        try {
            $response = $this->http
                ->timeout($this->config['timeout'] ?? 5)
                ->get(self::ENDPOINT, ['abn' => $abn, 'guid' => $guid]);
        } catch (ConnectionException $exception) {
            throw AbrException::unavailable($exception);
        }

        if ($response->serverError() || $response->status() === 429) {
            throw AbrException::unavailable(status: $response->status());
        }

        $payload = $response->successful() ? $this->decode($response->body()) : null;

        if ($payload === null) {
            throw AbrException::unexpectedResponse($response->status());
        }

        $message = (string) ($payload['Message'] ?? '');

        // The register answers HTTP 200 for both an unknown ABN and a GUID it does not know, with the reason in Message.
        if (stripos($message, 'guid') !== false) {
            throw AbrException::rejectedGuid($message);
        }

        if ($message !== '' || ($payload['EntityName'] ?? '') === '') {
            return null;
        }

        return new AbnDetails(
            abn: (string) ($payload['Abn'] ?? $abn),
            entityName: (string) $payload['EntityName'],
            status: (string) ($payload['AbnStatus'] ?? ''),
            entityType: (string) ($payload['EntityTypeName'] ?? ''),
            acn: self::filled($payload['Acn'] ?? null),
            state: self::filled($payload['AddressState'] ?? null),
            postcode: self::filled($payload['AddressPostcode'] ?? null),
            businessNames: array_values(array_filter((array) ($payload['BusinessName'] ?? []), 'is_string')),
            gstRegisteredFrom: self::date($payload['Gst'] ?? null),
        );
    }

    /**
     * The service only speaks JSONP, a JSON object wrapped in callback(...).
     *
     * @return ?array<string, mixed>
     */
    private function decode(string $body): ?array
    {
        if (preg_match('/^[^(]*\((.*)\)\s*;?\s*$/s', trim($body), $matches) !== 1) {
            return null;
        }

        $decoded = json_decode($matches[1], true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function filled(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function date(mixed $value): ?string
    {
        $value = self::filled($value);

        return $value !== null && strtotime($value) !== false
            ? CarbonImmutable::parse($value)->toDateString()
            : null;
    }
}
