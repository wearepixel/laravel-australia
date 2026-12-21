<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;
use Wearepixel\Australia\Abn as AbnNumber;
use Wearepixel\Australia\Abr\AbrClient;
use Wearepixel\Australia\Abr\AbrException;

/**
 * Checks an ABN's check digits. active() and matches() also look it up on the
 * Australian Business Register, which needs a GUID configured.
 */
final class Abn implements ValidationRule, ValidatorAwareRule
{
    private bool $mustBeActive = false;

    private ?string $nameField = null;

    private ?Validator $validator = null;

    /**
     * Require the ABN to be on the register and not cancelled.
     */
    public function active(): self
    {
        $this->mustBeActive = true;

        return $this;
    }

    /**
     * Require the ABN to be registered to the business or person named in another field.
     */
    public function matches(string $field): self
    {
        if ($field === '') {
            throw new InvalidArgumentException('The abn_matches rule needs the name of the field that holds the business name.');
        }

        $this->nameField = $field;

        return $this;
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failure = $this->failure($attribute, $value);

        if ($failure !== null) {
            $fail("australia::validation.{$failure[0]}")->translate($failure[1]);
        }
    }

    /**
     * @internal
     *
     * @return ?array{0: string, 1: array<string, string>} The translation key and its replacements, or null when the value passes.
     */
    public function failure(string $attribute, mixed $value): ?array
    {
        if (! AbnNumber::isValid($value)) {
            return ['abn', []];
        }

        if (! $this->mustBeActive && $this->nameField === null) {
            return null;
        }

        try {
            $business = app(AbrClient::class)->lookup((string) $value);
        } catch (AbrException $exception) {
            if (! $exception->registerUnavailable) {
                throw $exception;
            }

            report($exception);

            return config('australia.abr.when_unavailable') === 'pass' ? null : ['abn_unavailable', []];
        }

        if ($business === null) {
            return ['abn_not_found', []];
        }

        if ($this->mustBeActive && ! $business->isActive()) {
            return ['abn_inactive', []];
        }

        if ($this->nameField === null) {
            return null;
        }

        $field = $this->nameFieldFor($attribute);
        $name = data_get($this->validator?->getData(), $field);

        if (! is_string($name) || ! $business->nameMatches($name)) {
            return ['abn_name', ['other' => $this->validator?->getDisplayableAttribute($field) ?? $field]];
        }

        return null;
    }

    /**
     * For suppliers.*.abn matched against suppliers.*.name, the name in the same row as the ABN being checked.
     */
    private function nameFieldFor(string $attribute): string
    {
        $keys = explode('.', $attribute);

        return implode('.', array_map(
            fn (string $segment, int $position): string => $segment === '*' ? ($keys[$position] ?? $segment) : $segment,
            $segments = explode('.', (string) $this->nameField),
            array_keys($segments),
        ));
    }
}
