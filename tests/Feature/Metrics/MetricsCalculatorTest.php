<?php

namespace Tests\Feature\Metrics;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Actions\ChangeLeadStage;
use App\Domain\Leads\Actions\CreateLead;
use App\Domain\Leads\Actions\RegisterSale;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\DailyEntry;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Domain\Metrics\Support\MonthReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MetricsCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private function at(int $day): CarbonImmutable
    {
        return CarbonImmutable::create(2026, 5, $day, 10);
    }

    private function lead(int $day, LeadStage $stage = LeadStage::Welcomed): Lead
    {
        return app(CreateLead::class)->handle(['name' => 'Lead '.uniqid(), 'source' => LeadSource::Instagram], $stage, occurredAt: $this->at($day));
    }

    private function report(): MonthReport
    {
        return app(MetricsCalculator::class)->month(CarbonImmutable::create(2026, 5, 1));
    }

    public function test_funnel_metrics_come_from_stage_changes_on_the_day_they_happened(): void
    {
        $changeStage = app(ChangeLeadStage::class);

        $lead = $this->lead(3);
        $changeStage->handle($lead, LeadStage::Responded, occurredAt: $this->at(4));
        $changeStage->handle($lead, LeadStage::Scheduled, occurredAt: $this->at(6));
        $changeStage->handle($lead, LeadStage::NoShow, occurredAt: $this->at(9));
        $changeStage->handle($lead, LeadStage::Scheduled, occurredAt: $this->at(12));
        $changeStage->handle($lead, LeadStage::Attended, occurredAt: $this->at(13));
        $this->lead(13);

        $report = $this->report();

        $this->assertSame(1, $report->days['2026-05-03'][Metric::Welcomes->value]);
        $this->assertSame(1, $report->days['2026-05-04'][Metric::Responses->value]);
        $this->assertSame(1, $report->days['2026-05-09'][Metric::NoShows->value]);
        $this->assertSame(2, $report->total(Metric::Welcomes));
        $this->assertSame(2, $report->total(Metric::Scheduled));
        $this->assertSame(1, $report->total(Metric::Attended));
        // No-show % = no-shows ÷ agendados, UMA divisão só
        $this->assertSame(0.5, $report->indicators->noShowRate);
        $this->assertSame(0.5, $report->indicators->responseRate);
    }

    public function test_sale_after_follow_up_counts_as_follow_up_sale_and_gross_revenue(): void
    {
        $changeStage = app(ChangeLeadStage::class);
        $registerSale = app(RegisterSale::class);

        $direct = $this->lead(2, LeadStage::Attended);
        $registerSale->handle($direct, 320000, $this->at(5));

        $nurtured = $this->lead(2, LeadStage::Attended);
        $changeStage->handle($nurtured, LeadStage::FollowUp, occurredAt: $this->at(6));
        $registerSale->handle($nurtured, 185000, $this->at(20));

        $report = $this->report();

        $this->assertSame(1, $report->total(Metric::SalesNew));
        $this->assertSame(1, $report->total(Metric::SalesFollowUp));
        $this->assertSame(505000, $report->total(Metric::GrossRevenue));
        $this->assertSame(1, $report->days['2026-05-20'][Metric::SalesFollowUp->value]);
        $this->assertSame(1.0, $report->indicators->conversion);   // 2 vendas ÷ 2 realizados
        $this->assertSame(LeadStage::Won, $nurtured->fresh()->stage);
    }

    public function test_daily_entries_add_manual_welcomes_responses_and_cash(): void
    {
        DailyEntry::create(['date' => '2026-05-08', 'welcomes' => 10, 'responses' => 4, 'cash_revenue_cents' => 99000]);
        $this->lead(8);

        $report = $this->report();

        $this->assertSame(11, $report->days['2026-05-08'][Metric::Welcomes->value]);
        $this->assertSame(4, $report->total(Metric::Responses));
        $this->assertSame(99000, $report->total(Metric::CashRevenue));
        $this->assertNull($report->indicators->cashToGross);   // sem Fat. Bruto: sem base
    }

    public function test_each_week_sums_only_its_own_days(): void
    {
        foreach ([4 => 1, 5 => 2, 11 => 4, 12 => 8, 31 => 16] as $day => $welcomes) {
            DailyEntry::create(['date' => sprintf('2026-05-%02d', $day), 'welcomes' => $welcomes]);
        }

        $weeks = array_map(fn (array $week): int => $week['totals'][Metric::Welcomes->value], $this->report()->weeks);

        $this->assertSame([1, 6, 8, 0, 16], $weeks);
    }

    public function test_week_ranges_follow_the_settings(): void
    {
        app(Settings::class)->update(['metrics.week_ranges' => '1-15,16-fim']);
        DailyEntry::create(['date' => '2026-05-16', 'welcomes' => 3]);

        $report = $this->report();

        $this->assertCount(2, $report->weeks);
        $this->assertSame(3, $report->weeks[1]['totals'][Metric::Welcomes->value]);
    }

    public function test_report_survives_a_real_cache_store(): void
    {
        config(['cache.default' => 'file']);
        $this->lead(10);

        $this->assertSame(1, $this->report()->total(Metric::Welcomes));
        $this->assertSame(1, $this->report()->total(Metric::Welcomes), 'Segunda leitura vem do cache.');

        Cache::store('file')->flush();
    }

    public function test_cached_report_is_refreshed_when_data_changes(): void
    {
        $this->assertSame(0, $this->report()->total(Metric::Welcomes));

        $this->lead(10);

        $this->assertSame(1, $this->report()->total(Metric::Welcomes));
    }
}
