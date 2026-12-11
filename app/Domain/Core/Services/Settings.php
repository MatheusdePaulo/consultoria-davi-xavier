<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Configurações do painel: o valor salvo na tabela `settings` tem prioridade
 * sobre o padrão de config/dxavier.php. Chaves no formato "grupo.campo".
 */
class Settings
{
    private const CACHE_KEY = 'dxavier.settings';

    /**
     * Grupos de config/dxavier.php que o painel pode editar.
     *
     * @var list<string>
     */
    private const EDITABLE_GROUPS = ['company', 'compliance', 'automation', 'assistant', 'chatbot', 'site', 'students', 'metrics'];

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::query()->pluck('value', 'key')->all());

        return array_replace($this->defaults(), array_intersect_key($stored, $this->defaults()));
    }

    /**
     * Salva só as chaves conhecidas e devolve as que mudaram (antes → depois).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function update(array $values): array
    {
        $current = $this->all();
        $changes = [];

        foreach (array_intersect_key($values, $this->defaults()) as $key => $value) {
            if ($current[$key] === $value) {
                continue;
            }

            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            $changes[$key] = ['from' => $current[$key], 'to' => $value];
        }

        if ($changes !== []) {
            Cache::forget(self::CACHE_KEY);
        }

        return $changes;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return once(function (): array {
            $defaults = [];

            foreach (self::EDITABLE_GROUPS as $group) {
                foreach (config("dxavier.{$group}", []) as $field => $value) {
                    $defaults["{$group}.{$field}"] = $value;
                }
            }

            return $defaults;
        });
    }
}
