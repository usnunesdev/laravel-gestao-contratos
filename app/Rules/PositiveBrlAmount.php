<?php

namespace App\Rules;

use App\Support\MoneyFormatter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class PositiveBrlAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            if (MoneyFormatter::parseBrl((string) $value) < 1) {
                $fail('Informe um valor maior que zero.');
            }
        } catch (InvalidArgumentException) {
            $fail('Informe o valor no formato 1.234,56.');
        }
    }
}
