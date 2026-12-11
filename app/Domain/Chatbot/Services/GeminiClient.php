<?php

namespace App\Domain\Chatbot\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chamada ao Gemini (generateContent). A chave fica só no servidor (config services.gemini).
 * Qualquer falha devolve null: quem chama cai no roteiro fixo do chat.
 */
class GeminiClient
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @param  list<array{role: 'user'|'model', text: string}>  $messages
     * @param  int  $maxOutputTokens  inclui o "raciocínio" do modelo (ver generationConfig)
     * @param  int|null  $timeout  segundos; null = services.gemini.timeout (o do chat do site, curto)
     */
    public function reply(string $systemInstruction, array $messages, int $maxOutputTokens = 1024, float $temperature = 0.4, ?int $timeout = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
                ->timeout($timeout ?? (int) config('services.gemini.timeout', 15))
                ->acceptJson()
                ->post(sprintf(self::ENDPOINT, rawurlencode((string) config('services.gemini.model'))), [
                    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                    'contents' => array_map(fn (array $message): array => [
                        'role' => $message['role'],
                        'parts' => [['text' => $message['text']]],
                    ], $messages),
                    'generationConfig' => $this->generationConfig($maxOutputTokens, $temperature),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Mini Xavier: Gemini fora do ar', ['error' => $exception->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            // Nunca registrar a mensagem do visitante (dado pessoal): só o status.
            Log::warning('Mini Xavier: Gemini respondeu com erro', ['status' => $response->status()]);

            return null;
        }

        if ($response->json('candidates.0.finishReason') === 'MAX_TOKENS') {
            Log::warning('Mini Xavier: resposta do Gemini cortada pelo limite de tokens');

            return null;
        }

        $text = collect($response->json('candidates.0.content.parts', []))->pluck('text')->filter()->implode('');

        return trim($text) === '' ? null : trim($text);
    }

    /**
     * O limite de tokens inclui o "raciocínio" do modelo: com pouco espaço, a resposta sai cortada ou vazia.
     *
     * @return array<string, mixed>
     */
    private function generationConfig(int $maxOutputTokens, float $temperature): array
    {
        $config = ['temperature' => $temperature, 'maxOutputTokens' => $maxOutputTokens];
        $thinkingLevel = config('services.gemini.thinking_level');

        if (filled($thinkingLevel)) {
            $config['thinkingConfig'] = ['thinkingLevel' => (string) $thinkingLevel];
        }

        return $config;
    }
}
