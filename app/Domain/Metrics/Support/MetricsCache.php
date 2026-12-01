<?php

namespace App\Domain\Metrics\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache curto das métricas. Qualquer alteração em eventos de lead, vendas ou registros do dia
 * troca a "versão" e invalida tudo na hora (não é preciso esperar o tempo expirar).
 */
final class MetricsCache
{
    private const VERSION_KEY = 'metrics.version';

    private const TTL_SECONDS = 300;

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, Closure $callback): mixed
    {
        $version = Cache::get(self::VERSION_KEY, 0);

        return Cache::remember("metrics.v{$version}.{$key}", self::TTL_SECONDS, $callback);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 0) + 1);
    }
}
