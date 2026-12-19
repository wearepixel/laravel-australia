<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Mobile as MobileNumber;

final class Mobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! MobileNumber::isValid($value)) {
            $fail('australia::validation.mobile')->translate();
        }
    }
}
