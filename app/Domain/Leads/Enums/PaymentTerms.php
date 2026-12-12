<?php

namespace App\Domain\Leads\Enums;

/**
 * Como a venda foi paga: à vista (uma parcela, já recebida) ou a prazo (parcelas mensais).
 */
enum PaymentTerms: string
{
    case Upfront = 'upfront';
    case Installments = 'installments';

    public function label(): string
    {
        return match ($this) {
            self::Upfront => 'À vista',
            self::Installments => 'A prazo',
        };
    }
}
