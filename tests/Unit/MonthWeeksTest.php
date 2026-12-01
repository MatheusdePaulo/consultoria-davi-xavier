<?php

namespace Tests\Unit;

use App\Domain\Core\Support\MonthWeeks;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MonthWeeksTest extends TestCase
{
    public function test_default_spec_splits_april_like_the_spreadsheet(): void
    {
        $weeks = MonthWeeks::fromSpec('1-4,5-11,12-18,19-25,26-fim')->forMonth(CarbonImmutable::create(2026, 4, 1));

        $this->assertCount(5, $weeks);
        $this->assertSame('2026-04-01', $weeks[0]['start']->toDateString());
        $this->assertSame('2026-04-04', $weeks[0]['end']->toDateString());
        $this->assertSame('2026-04-26', $weeks[4]['start']->toDateString());
        $this->assertSame('2026-04-30', $weeks[4]['end']->toDateString());
    }

    public function test_last_week_ends_on_the_last_day_of_february(): void
    {
        $weeks = MonthWeeks::fromSpec('1-7,8-14,15-21,22-fim')->forMonth(CarbonImmutable::create(2027, 2, 10));

        $this->assertSame('2027-02-28', end($weeks)['end']->toDateString());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSpecs(): array
    {
        return [
            'vazio' => [''],
            'não começa no 1' => ['2-7,8-fim'],
            'buraco entre semanas' => ['1-4,6-fim'],
            'última sem fim' => ['1-15,16-31'],
            'fim no meio' => ['1-fim,5-fim'],
            'formato errado' => ['1 a 7,8-fim'],
            'final antes do início' => ['1-4,5-3,4-fim'],
        ];
    }

    #[DataProvider('invalidSpecs')]
    public function test_invalid_specs_are_rejected(string $spec): void
    {
        $this->assertFalse(MonthWeeks::isValid($spec));

        $this->expectException(InvalidArgumentException::class);
        MonthWeeks::fromSpec($spec);
    }
}
