<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Abr;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;
use Wearepixel\Australia\State;

/**
 * What the Australian Business Register holds against an ABN.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class AbnDetails implements Arrayable
{
    /**
     * @param  string  $entityName  The registered legal name, which often differs from the name a business trades under.
     * @param  list<string>  $businessNames
     * @param  ?string  $gstRegisteredFrom  Y-m-d, or null when the entity is not registered for GST.
     */
    public function __construct(
        public string $abn,
        public string $entityName,
        public string $status,
        public string $entityType = '',
        public ?string $acn = null,
        public ?string $state = null,
        public ?string $postcode = null,
        public array $businessNames = [],
        public ?string $gstRegisteredFrom = null,
    ) {}

    /**
     * @param  array<string, mixed>  $details
     */
    public static function fromArray(array $details): self
    {
        return new self(
            abn: (string) ($details['abn'] ?? ''),
            entityName: (string) ($details['entityName'] ?? ''),
            status: (string) ($details['status'] ?? ''),
            entityType: (string) ($details['entityType'] ?? ''),
            acn: $details['acn'] ?? null,
            state: $details['state'] ?? null,
            postcode: $details['postcode'] ?? null,
            businessNames: array_values((array) ($details['businessNames'] ?? [])),
            gstRegisteredFrom: $details['gstRegisteredFrom'] ?? null,
        );
    }

    /**
     * A cancelled ABN still resolves on the register.
     */
    public function isActive(): bool
    {
        return strcasecmp($this->status, 'Active') === 0;
    }

    public function isRegisteredForGst(?CarbonImmutable $on = null): bool
    {
        return $this->gstRegisteredFrom !== null
            && CarbonImmutable::parse($this->gstRegisteredFrom)->lessThanOrEqualTo($on ?? CarbonImmutable::now());
    }

    public function state(): ?State
    {
        return State::fromName($this->state);
    }

    /**
     * Whether a name is the entity's registered name or one of its business names.
     * Case, punctuation, "&" against "and", and a company suffix such as Pty Ltd are ignored.
     */
    public function nameMatches(string $name): bool
    {
        $name = self::comparable($name);

        return $name !== '' && in_array(
            $name,
            array_map(self::comparable(...), [$this->entityName, ...$this->businessNames]),
            true,
        );
    }

    public function addressMatches(State|string|null $state, string|int|null $postcode): bool
    {
        $state = $state instanceof State ? $state : State::fromName($state);

        return $state !== null
            && $state === $this->state()
            && trim((string) $postcode) === $this->postcode;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    private static function comparable(string $value): string
    {
        $value = str_replace(['&', "'", '’'], [' and ', '', ''], mb_strtolower($value));
        $value = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value));

        return trim((string) preg_replace('/\s*\b(?:(?:pty|proprietary)\s+)?(?:ltd|limited)$/u', '', $value));
    }
}
