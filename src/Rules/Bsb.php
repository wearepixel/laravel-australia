<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Bsb as BsbNumber;

final class Bsb implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! BsbNumber::isValid($value)) {
            $fail('australia::validation.bsb')->translate();
        }
    }
}
