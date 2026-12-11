<?php

namespace App\Domain\Chatbot\Services;

use App\Domain\Chatbot\Enums\AssistantMode;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Assistente de vendas do painel: o Gemini SUGERE mensagens de WhatsApp para o Davi revisar e enviar.
 *
 * O prompt tem 3 partes: "base" (Configurações), o objetivo da situação escolhida (Configurações) e as regras
 * fixas abaixo (compliance e formato da resposta), que o painel não deixa apagar.
 * Para a IA vai só o necessário (LGPD): primeiro nome e dados do funil/plano. Nunca telefone, e-mail ou anotações.
 */
class SalesAssistant
{
    /** Separador entre as sugestões na resposta da IA. */
    private const SEPARATOR = '---';

    /**
     * Segundos de espera pelo Gemini. Escrever 3 sugestões leva de ~10 a 30 s (varia muito);
     * o chat do site usa o limite curto de services.gemini.timeout.
     */
    public const TIMEOUT = 45;

    public function __construct(
        private GeminiClient $gemini,
        private Settings $settings,
        private ComplianceWords $compliance,
    ) {}

    public function isAvailable(): bool
    {
        return $this->gemini->isConfigured();
    }

    /**
     * @return list<array{text: string, alerts: list<string>}>|null null = IA sem chave, fora do ar ou resposta vazia
     */
    public function suggest(AssistantMode $mode, string $conversation, ?string $note = null, ?Lead $lead = null, ?Student $student = null): ?array
    {
        $reply = $this->gemini->reply(
            $this->instructions($mode),
            [['role' => 'user', 'text' => $this->request($conversation, $note, $lead, $student)]],
            maxOutputTokens: 2048,
            temperature: 0.8,
            timeout: self::TIMEOUT,
        );

        if ($reply === null) {
            return null;
        }

        $suggestions = $this->parse($reply);

        return $suggestions === [] ? null : $suggestions;
    }

    public function instructions(AssistantMode $mode): string
    {
        $owner = (string) $this->settings->get('company.owner_name');
        $words = implode(', ', (array) $this->settings->get('compliance.forbidden_words', []));
        $separator = self::SEPARATOR;

        return <<<PROMPT
        {$this->settings->get('assistant.base')}

        {$this->settings->get($mode->settingKey())}

        Regras que você NUNCA quebra:
        - Não prometa nem garanta resultado. Cada pessoa responde de um jeito.
        - Não monte dieta, cardápio, plano alimentar nem rotina de exercícios, e não dê orientação médica nem de suplementação.
        - Não invente preço, desconto, prazo ou condição: use só valores que estiverem no contexto ou na observação do {$owner}.
        - Não use estas palavras: {$words}.
        - Não diga que é uma inteligência artificial: a mensagem será enviada pelo próprio {$owner}.

        Formato da resposta: escreva exatamente 3 opções de mensagem, diferentes entre si (por exemplo: uma mais curta, uma mais acolhedora e uma mais direta).
        Separe as opções com uma linha contendo somente {$separator}.
        Não escreva títulos, numeração, aspas nem comentários: só as mensagens, prontas para colar no WhatsApp.
        PROMPT;
    }

    /**
     * O pedido enviado à IA: contexto do lead/aluno, a observação do Davi e a conversa colada.
     */
    public function request(string $conversation, ?string $note = null, ?Lead $lead = null, ?Student $student = null): string
    {
        $context = array_filter([
            $lead ? $this->leadContext($lead) : null,
            $student ? $this->studentContext($student) : null,
            filled($note) ? "Observação do Davi: {$note}" : null,
        ]);

        return implode("\n\n", [
            $context === [] ? 'Contexto: (não informado)' : "Contexto:\n".implode("\n", $context),
            "Conversa / última mensagem recebida:\n{$conversation}",
        ]);
    }

    private function leadContext(Lead $lead): string
    {
        return implode("\n", array_filter([
            '- Lead: '.Str::before($lead->name, ' '),
            "- Etapa no funil: {$lead->stage->label()}",
            '- Chegou por: '.$lead->source->label(),
            filled($lead->objection) ? "- Objeção anotada: {$lead->objection}" : null,
            filled($lead->next_step) ? "- Próximo passo anotado: {$lead->next_step}" : null,
        ]));
    }

    private function studentContext(Student $student): string
    {
        $membership = $student->currentMembership;
        $overdue = $student->payments()->overdue()->orderBy('due_on')->get();
        $today = CarbonImmutable::today();

        return implode("\n", array_filter([
            '- Aluno: '.Str::before($student->name, ' '),
            "- Situação: {$student->status->label()}",
            filled($student->goal) ? "- Objetivo: {$student->goal}" : null,
            $membership ? "- Plano atual: {$membership->plan_name}, termina em {$membership->ends_on->format('d/m/Y')} (".$this->daysFromToday($membership->ends_on, $today).')' : null,
            $overdue->isNotEmpty()
                ? '- Parcelas atrasadas: '.$overdue->count().', total de R$ '.number_format($overdue->sum('amount_cents') / 100, 2, ',', '.')
                    .'; a mais antiga venceu em '.$overdue->first()->due_on->format('d/m/Y')
                : null,
        ]));
    }

    private function daysFromToday(CarbonImmutable $date, CarbonImmutable $today): string
    {
        $days = (int) $today->diffInDays($date, false);

        return match (true) {
            $days > 0 => "faltam {$days} dias",
            $days < 0 => 'terminou há '.abs($days).' dias',
            default => 'termina hoje',
        };
    }

    /**
     * Separa as sugestões e marca as que têm palavra de alerta (o Davi decide; não esconde).
     *
     * @return list<array{text: string, alerts: list<string>}>
     */
    private function parse(string $reply): array
    {
        $parts = preg_split('/^\s*-{3,}\s*$/m', $reply) ?: [];
        $suggestions = [];

        foreach ($parts as $part) {
            // Tira numeração ou rótulo que a IA às vezes coloca mesmo pedindo para não colocar ("1.", "Opção 2:").
            $text = trim((string) preg_replace('/^\s*(?:op[cç][aã]o\s*\d+\s*[:.)\-–]?|\d+\s*[.)\-–])\s*/iu', '', trim($part)));
            $text = trim($text, " \t\n\r\"“”");

            if ($text === '') {
                continue;
            }

            $suggestions[] = ['text' => mb_substr($text, 0, 1200), 'alerts' => $this->compliance->foundIn($text)];
        }

        return array_slice($suggestions, 0, 3);
    }
}
