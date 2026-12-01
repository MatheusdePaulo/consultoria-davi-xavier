<?php

namespace App\Http\Controllers\Admin\Metrics;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Lê o mês da URL (?mes=2026-04). Mês inválido ou ausente = mês atual.
 */
final class MonthParameter
{
    public static function from(Request $request, string $key = 'mes'): CarbonImmutable
    {
        $value = $request->query($key);

        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return CarbonImmutable::createFromFormat('!Y-m', $value)->startOfMonth();
        }

        return CarbonImmutable::today()->startOfMonth();
    }
}
