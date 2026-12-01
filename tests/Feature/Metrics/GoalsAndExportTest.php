<?php

namespace Tests\Feature\Metrics;

use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\DailyEntry;
use App\Domain\Metrics\Models\MonthlyGoal;
use App\Domain\Metrics\Services\GoalProgress;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class GoalsAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_saves_goals_with_money_in_reais(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.automation.goals.update'), [
                'month' => '2026-05',
                'goals' => [Metric::Welcomes->value => '100', Metric::CashRevenue->value => '10.000,00'],
            ])->assertSessionHasNoErrors();

        $this->assertSame(100, MonthlyGoal::query()->where('metric', Metric::Welcomes)->value('target'));
        $this->assertSame(1000000, MonthlyGoal::query()->where('metric', Metric::CashRevenue)->value('target'));
    }

    public function test_goal_is_flagged_when_the_month_is_behind_pace(): void
    {
        MonthlyGoal::create(['month' => '2026-05-01', 'metric' => Metric::Welcomes, 'target' => 310]);
        DailyEntry::create(['date' => '2026-05-02', 'welcomes' => 50]);

        $report = app(MetricsCalculator::class)->month(CarbonImmutable::create(2026, 5, 1));
        [$goal] = app(GoalProgress::class)->forReport($report, CarbonImmutable::create(2026, 5, 10));

        $this->assertSame(100, $goal['expected']);   // 310 × 10/31
        $this->assertTrue($goal['behind']);

        [$onTrack] = app(GoalProgress::class)->forReport($report, CarbonImmutable::create(2026, 5, 3));
        $this->assertFalse($onTrack['behind']);
    }

    public function test_xlsx_export_has_correct_week_formulas(): void
    {
        DailyEntry::create(['date' => '2026-04-08', 'welcomes' => 2, 'cash_revenue_cents' => 185000]);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.reports.month', ['format' => 'xlsx', 'mes' => '2026-04']));

        $response->assertOk()->assertDownload('acompanhamento-2026-04.xlsx');

        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('Boas-vindas', $sheet->getCell('B3')->getValue());
        $this->assertSame(2, $sheet->getCell('J3')->getValue());                    // dia 8 = coluna J
        $this->assertSame('=SUM(G3:M3)', $sheet->getCell('D14')->getValue());       // Sem. 2 = dias 5–11
        $this->assertSame(2, $sheet->getCell('D14')->getCalculatedValue());
        $this->assertEquals(1850, $sheet->getCell('D22')->getCalculatedValue());     // a fórmula que faltava na planilha antiga
    }

    public function test_pdf_export_downloads(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.reports.month', ['format' => 'pdf', 'mes' => '2026-04']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_assistant_export_has_no_money_rows(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.month', ['format' => 'xlsx', 'mes' => '2026-04']));

        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $labels = array_map(fn (int $row): mixed => $sheet->getCell("B{$row}")->getValue(), range(3, 11));

        $this->assertNotContains('Fat. Caixa', $labels);
        $this->assertNotContains('Fat. Bruto', $labels);
    }
}
