<?php

namespace App\Domain\Core\Support;

use InvalidArgumentException;

/**
 * Dinheiro em centavos (inteiro) ↔ texto em reais.
 */
final class Money
{
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * Aceita "1850", "1.850,00", "1850,5", "R$ 1.850" e devolve centavos.
     */
    public static function parse(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value) || is_float($value)) {
            return (int) round($value * 100);
        }

        $clean = preg_replace('/[^\d,.\-]/', '', $value) ?? '';

        if (str_contains($clean, ',')) {
            $clean = str_replace(['.', ','], ['', '.'], $clean);
        } elseif (substr_count($clean, '.') > 1 || preg_match('/\.\d{3}$/', $clean)) {
            $clean = str_replace('.', '', $clean);
        }

        if (! is_numeric($clean)) {
            throw new InvalidArgumentException("Valor em dinheiro inválido: {$value}");
        }

        return (int) round(((float) $clean) * 100);
    }
}
