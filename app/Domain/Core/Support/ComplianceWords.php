<?php

namespace App\Domain\Core\Support;

use App\Domain\Core\Services\Settings;
use Illuminate\Support\Str;

/**
 * Procura as "palavras que geram alerta" (Configurações → compliance) num texto.
 * Só avisa — quem decide publicar é o Davi.
 */
class ComplianceWords
{
    public function __construct(private Settings $settings) {}

    /**
     * @return list<string>
     */
    public function foundIn(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        $haystack = ' '.Str::lower(Str::ascii($text)).' ';
        $found = [];

        foreach ((array) $this->settings->get('compliance.forbidden_words', []) as $word) {
            $needle = Str::lower(Str::ascii(trim((string) $word)));

            if ($needle !== '' && preg_match('/(?<![a-z0-9])'.preg_quote($needle, '/').'/u', $haystack) === 1) {
                $found[] = (string) $word;
            }
        }

        return $found;
    }
}
