<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\State;

final class Postcode implements ValidationRule
{
    private ?State $state = null;

    /**
     * Require the postcode to belong to one state, usually the one chosen elsewhere on the form.
     */
    public function in(State|string|null $state): self
    {
        $this->state = is_string($state) ? State::fromName($state) : $state;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $state = is_string($value) || is_int($value) ? State::fromPostcode($value) : null;

        if ($state === null) {
            $fail('australia::validation.postcode')->translate();

            return;
        }

        if ($this->state !== null && $state !== $this->state) {
            $fail('australia::validation.postcode_in_state')->translate(['state' => $this->state->label()]);
        }
    }
}
