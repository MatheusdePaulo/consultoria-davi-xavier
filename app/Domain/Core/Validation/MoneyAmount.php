<?php

namespace App\Domain\Core\Validation;

use App\Domain\Core\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * Valor em reais digitado no formato brasileiro ("3.200,00"), maior que zero.
 */
class MoneyAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('Valor inválido. Use o formato 3.200,00.');

            return;
        }

        try {
            if (Money::parse((string) $value) <= 0) {
                $fail('Informe um valor maior que zero.');
            }
        } catch (InvalidArgumentException) {
            $fail('Valor inválido. Use o formato 3.200,00.');
        }
    }
}
