<?php

namespace App\Domain\Students\Enums;

enum PaymentMethod: string
{
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case Boleto = 'boleto';
    case Transfer = 'transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::CreditCard => 'Cartão de crédito',
            self::Boleto => 'Boleto',
            self::Transfer => 'Transferência',
            self::Cash => 'Dinheiro',
        };
    }
}
