<?php

namespace App\Console\Commands;

use App\Domain\Core\Support\Money;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Import\ImportLegacyMonth;
use App\Domain\Metrics\Import\LegacySpreadsheetReader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('metrics:import-xlsx {file : Caminho do .xlsx} {--year= : Ano (padrão: o das datas da planilha)} {--month= : Mês 1–12 (padrão: o nome da aba)} {--dry-run : Só mostra o que seria importado} {--force : Importa sem pedir confirmação}')]
#[Description('Importa o histórico da planilha antiga de acompanhamento mensal')]
class ImportMetricsSpreadsheet extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LegacySpreadsheetReader $reader, ImportLegacyMonth $import): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->components->error("Arquivo não encontrado: {$file}");

            return self::FAILURE;
        }

        try {
            $months = $reader->read(
                $file,
                $this->option('year') !== null ? (int) $this->option('year') : null,
                $this->option('month') !== null ? (int) $this->option('month') : null,
            );
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($months as $month) {
            $this->components->twoColumnDetail("<fg=red;options=bold>Aba \"{$month->sheetName}\"</>", $month->month->translatedFormat('F \d\e Y'));

            $this->table(['Indicador', 'Total do mês'], array_map(fn (Metric $metric): array => [
                $metric->label(),
                $metric->isMoney() ? Money::format($month->total($metric)) : $month->total($metric),
            ], Metric::cases()));

            $this->line('  Leads na tabela Fechamento/FUP: '.count($month->leads));

            foreach ($month->warnings as $warning) {
                $this->components->warn($warning);
            }
        }

        if ($this->option('dry-run')) {
            $this->components->info('Simulação: nada foi gravado.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Importar? Os números desses meses serão substituídos.', false)) {
            $this->components->info('Nada foi gravado.');

            return self::SUCCESS;
        }

        foreach ($months as $month) {
            $result = $import->handle($month);
            $this->components->info("{$month->sheetName}: {$result['days']} dia(s) gravado(s), {$result['leads_created']} lead(s) criado(s), {$result['leads_skipped']} já existiam.");
        }

        return self::SUCCESS;
    }
}
