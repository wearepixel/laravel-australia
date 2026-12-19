<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Medicare as MedicareNumber;

final class Medicare implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! MedicareNumber::isValid($value)) {
            $fail('australia::validation.medicare')->translate();
        }
    }
}
