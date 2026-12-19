<?php

declare(strict_types=1);

namespace Wearepixel\Australia\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Wearepixel\Australia\Abn as AbnNumber;

final class Abn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! AbnNumber::isValid($value)) {
            $fail('australia::validation.abn')->translate();
        }
    }
}
