<?php

namespace App\Domain\Chatbot\Enums;

/**
 * Situações do Assistente de vendas. Cada uma tem o seu prompt em Configurações ("assistant.<valor>").
 */
enum AssistantMode: string
{
    case CloseLead = 'close_lead';
    case Welcome = 'welcome';
    case Objection = 'objection';
    case LatePayment = 'late_payment';
    case Renewal = 'renewal';
    case ReviewRequest = 'review_request';

    public function label(): string
    {
        return match ($this) {
            self::CloseLead => 'Fechar lead novo',
            self::Welcome => 'Boas-vindas',
            self::Objection => 'Responder objeção',
            self::LatePayment => 'Cobrar aluno atrasado',
            self::Renewal => 'Renovação',
            self::ReviewRequest => 'Pedir avaliação',
        };
    }

    /**
     * Para quem é a mensagem: as três primeiras são para leads, as outras para alunos.
     */
    public function isForStudent(): bool
    {
        return in_array($this, [self::LatePayment, self::Renewal, self::ReviewRequest], true);
    }

    public function settingKey(): string
    {
        return "assistant.{$this->value}";
    }
}
