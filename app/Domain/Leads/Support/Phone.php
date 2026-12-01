<?php

namespace App\Domain\Leads\Support;

/**
 * Telefones no formato E.164 (+5585999990000). Números brasileiros sem DDI ganham +55.
 */
final class Phone
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $hasPlus = str_starts_with(trim($phone), '+');
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($hasPlus) {
            return '+'.$digits;
        }

        $digits = ltrim($digits, '0');

        // 10 ou 11 dígitos = DDD + número brasileiro
        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '+55'.$digits;
        }

        return '+'.$digits;
    }

    /**
     * Só os dígitos (formato que o wa.me espera).
     */
    public static function digits(?string $e164): string
    {
        return preg_replace('/\D+/', '', (string) $e164) ?? '';
    }

    /**
     * Exibição amigável: +55 (85) 99999-0000.
     */
    public static function format(?string $e164): string
    {
        $digits = self::digits($e164);

        if (str_starts_with($digits, '55') && (strlen($digits) === 12 || strlen($digits) === 13)) {
            $local = substr($digits, 4);

            return sprintf('+55 (%s) %s-%s', substr($digits, 2, 2), substr($local, 0, -4), substr($local, -4));
        }

        return $e164 ?? '';
    }
}
