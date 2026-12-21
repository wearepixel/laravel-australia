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
     * Case, punctuation, "&" against "and", and a company suffix such as Pty Ltd are ignored,
     * and a sole trader matches with their given name first.
     */
    public function nameMatches(string $name): bool
    {
        $name = self::comparable($name);

        if ($name === '') {
            return false;
        }

        $registered = array_merge($this->personNames(), [$this->entityName], $this->businessNames);

        return in_array($name, array_map(self::comparable(...), $registered), true);
    }

    /**
     * The register writes a sole trader as "SURNAME, GIVEN NAMES". These are the ways that person would write it themselves.
     *
     * @return list<string>
     */
    private function personNames(): array
    {
        if (stripos($this->entityType, 'individual') === false || substr_count($this->entityName, ',') !== 1) {
            return [];
        }

        [$surname, $givenNames] = array_map(trim(...), explode(',', $this->entityName));
        $firstName = strtok($givenNames, ' ');

        return ["{$givenNames} {$surname}", "{$firstName} {$surname}", "{$surname} {$firstName}"];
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
