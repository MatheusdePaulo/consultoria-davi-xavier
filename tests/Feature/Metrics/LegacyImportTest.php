<?php

namespace Tests\Feature\Metrics;

use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Import\ImportLegacyMonth;
use App\Domain\Metrics\Import\LegacySpreadsheetReader;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\LegacySpreadsheetFixture;
use Tests\TestCase;

/**
 * Critério de aceite da Fase 2: abril tem que bater com a planilha real
 * (54 boas-vindas, 1 venda nova, 1 venda FUP, Fat. Caixa R$ 1.850 no dia 8) — sem herdar os erros dela.
 */
class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private function importApril(): void
    {
        $months = app(LegacySpreadsheetReader::class)->read(LegacySpreadsheetFixture::april());
        app(ImportLegacyMonth::class)->handle($months[0]);
    }

    public function test_reader_uses_the_column_position_and_warns_about_the_wrong_dates(): void
    {
        $months = app(LegacySpreadsheetReader::class)->read(LegacySpreadsheetFixture::april());

        $this->assertCount(1, $months);
        $april = $months[0];
        $this->assertSame('2026-04-01', $april->month->toDateString());
        $this->assertSame(54, $april->total(Metric::Welcomes));
        $this->assertSame(1, $april->days['2026-04-02'][Metric::SalesNew->value]);
        $this->assertSame(1, $april->days['2026-04-06'][Metric::SalesFollowUp->value]);
        $this->assertSame(185000, $april->days['2026-04-08'][Metric::CashRevenue->value]);
        $this->assertStringContainsString('25 coluna(s) têm data de outro mês', $april->warnings[0]);
        $this->assertSame('Juan', $april->leads[0]['name']);
    }

    public function test_april_numbers_match_the_spreadsheet_without_its_formula_bugs(): void
    {
        $this->importApril();

        $report = app(MetricsCalculator::class)->month(CarbonImmutable::create(2026, 4, 1));

        $this->assertSame(54, $report->total(Metric::Welcomes));
        $this->assertSame(1, $report->total(Metric::SalesNew));
        $this->assertSame(1, $report->total(Metric::SalesFollowUp));
        $this->assertSame(2, $report->indicators->salesTotal);
        $this->assertSame(0.5, $report->indicators->salesNewShare);
        $this->assertSame(0.5, $report->indicators->salesFollowUpShare);
        $this->assertSame(185000, $report->days['2026-04-08'][Metric::CashRevenue->value]);
        // A planilha mostrava Fat. Caixa = 0 no compilado (D22 sem fórmula). Aqui o total sai certo:
        $this->assertSame(185000, $report->total(Metric::CashRevenue));
        $this->assertSame(0, $report->total(Metric::GrossRevenue));

        // Semanas 1–4, 5–11, 12–18, 19–25, 26–30 (iguais às colunas da planilha)
        $weeks = array_map(fn (array $week): int => $week['totals'][Metric::Welcomes->value], $report->weeks);
        $this->assertSame([1, 13, 13, 11, 16], $weeks);
        $this->assertSame(1, $report->weeks[0]['totals'][Metric::SalesNew->value]);
        $this->assertSame(1, $report->weeks[1]['totals'][Metric::SalesFollowUp->value]);
        $this->assertSame(185000, $report->weeks[1]['totals'][Metric::CashRevenue->value]);

        // Sem agendamentos/realizados: as taxas ficam "sem base" em vez de #DIV/0!
        $this->assertNull($report->indicators->noShowRate);
        $this->assertNull($report->indicators->conversion);
        $this->assertNull($report->indicators->cashToGross);
        $this->assertSame(0.0, $report->indicators->responseRate);
    }

    public function test_reimporting_the_same_month_replaces_instead_of_duplicating(): void
    {
        $this->importApril();
        $this->importApril();

        $report = app(MetricsCalculator::class)->month(CarbonImmutable::create(2026, 4, 1));

        $this->assertSame(54, $report->total(Metric::Welcomes));
        $this->assertSame(1, Lead::query()->count());
        $lead = Lead::query()->firstOrFail();
        $this->assertSame(LeadStage::FollowUp, $lead->stage);
        $this->assertSame('+552299999999', $lead->phone);
    }

    public function test_owner_imports_through_the_panel_with_preview(): void
    {
        $owner = User::factory()->owner()->create();
        $file = new UploadedFile(LegacySpreadsheetFixture::april(), 'Acompanhamento.xlsx', null, null, true);

        $preview = $this->actingAs($owner)->post(route('admin.automation.import.store'), ['file' => $file]);
        $preview->assertOk()->assertSee('Conferir antes de importar')->assertSee('R$ 1.850,00')->assertSee('Juan');

        $token = $preview->viewData('token');
        $this->assertSame(0, Lead::query()->count(), 'A pré-visualização não grava nada.');

        $this->actingAs($owner)->put(route('admin.automation.import.update'), ['token' => $token])
            ->assertRedirect(route('admin.dashboard', ['mes' => '2026-04']));

        $this->actingAs($owner)->get(route('admin.dashboard', ['mes' => '2026-04']))
            ->assertOk()
            ->assertSee('R$ 1.850,00');
        $this->assertDatabaseHas('audit_logs', ['event' => 'metrics.imported']);
    }

    public function test_assistant_cannot_import(): void
    {
        $file = new UploadedFile(LegacySpreadsheetFixture::april(), 'Acompanhamento.xlsx', null, null, true);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.automation.import.store'), ['file' => $file])
            ->assertForbidden();
    }

    public function test_import_command_dry_run_writes_nothing(): void
    {
        $this->artisan('metrics:import-xlsx', ['file' => LegacySpreadsheetFixture::april(), '--dry-run' => true])
            ->expectsOutputToContain('Simulação: nada foi gravado.')
            ->assertSuccessful();

        $this->assertDatabaseCount('daily_entries', 0);
    }

    public function test_import_command_with_force_writes_the_month(): void
    {
        $this->artisan('metrics:import-xlsx', ['file' => LegacySpreadsheetFixture::april(), '--force' => true])->assertSuccessful();

        $this->assertSame(54, app(MetricsCalculator::class)->month(CarbonImmutable::create(2026, 4, 1))->total(Metric::Welcomes));
    }
}
