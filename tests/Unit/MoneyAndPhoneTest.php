<?php

namespace Tests\Unit;

use App\Domain\Core\Support\Money;
use App\Domain\Leads\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyAndPhoneTest extends TestCase
{
    /**
     * @return array<string, array{string|int|float, int}>
     */
    public static function moneyInputs(): array
    {
        return [
            'brasileiro com centavos' => ['1.850,00', 185000],
            'sem separador' => ['1850', 185000],
            'milhar com ponto' => ['3.200', 320000],
            'decimal com ponto' => ['18.50', 1850],
            'com R$' => ['R$ 3.200,50', 320050],
            'número da planilha' => [1850, 185000],
        ];
    }

    #[DataProvider('moneyInputs')]
    public function test_money_parses_to_cents(string|int|float $input, int $cents): void
    {
        $this->assertSame($cents, Money::parse($input));
    }

    public function test_money_formats_in_reais(): void
    {
        $this->assertSame('R$ 1.850,00', Money::format(185000));
    }

    public function test_phone_is_normalized_to_e164(): void
    {
        $this->assertSame('+5585999990000', Phone::normalize('(85) 99999-0000'));
        $this->assertSame('+552299999999', Phone::normalize('2299999999'));
        $this->assertSame('+5585999990000', Phone::normalize('+55 85 99999-0000'));
        $this->assertNull(Phone::normalize('  '));
        $this->assertSame('+55 (85) 99999-0000', Phone::format('+5585999990000'));
    }
}
