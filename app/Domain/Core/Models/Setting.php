<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuração editável pelo painel (chave → valor JSON).
 * Leia sempre pelo serviço App\Domain\Core\Services\Settings, que aplica os padrões e o cache.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
