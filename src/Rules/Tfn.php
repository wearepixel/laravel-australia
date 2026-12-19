<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Tfn as TfnNumber;

final class Tfn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! TfnNumber::isValid($value)) {
            $fail('australia::validation.tfn')->translate();
        }
    }
}
