<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Acn as AcnNumber;

final class Acn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! AcnNumber::isValid($value)) {
            $fail('australia::validation.acn')->translate();
        }
    }
}
