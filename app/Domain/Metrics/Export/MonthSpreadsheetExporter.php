<?php

namespace App\Domain\Metrics\Export;

use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Support\MonthReport;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exporta o mês no mesmo desenho da planilha antiga (grade diária → semanas → compilado),
 * mas com as somas certas: as semanas e totais são FÓRMULAS apontando para as linhas corretas,
 * então quem abrir no Excel consegue conferir.
 */
class MonthSpreadsheetExporter
{
    private const FIRST_DAY_COLUMN = 3;

    public function store(MonthReport $report, string $path, bool $includeMoney = true): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ucfirst($report->month->translatedFormat('F')));

        $metrics = array_values(array_filter(Metric::cases(), fn (Metric $metric): bool => $includeMoney || ! $metric->isMoney()));
        $dayRows = $this->writeDailyGrid($sheet, $report, $metrics);
        $weekRows = $this->writeWeeks($sheet, $report, $metrics, $dayRows, 4 + count($metrics));
        $this->writeCompiled($sheet, $report, $metrics, $weekRows, 6 + 2 * count($metrics), $includeMoney);

        $sheet->getColumnDimension('B')->setWidth(18);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * @param  list<Metric>  $metrics
     * @return array<string, int> metric => linha
     */
    private function writeDailyGrid(Worksheet $sheet, MonthReport $report, array $metrics): array
    {
        $sheet->setCellValue('B2', ucfirst($report->month->translatedFormat('F Y')));
        $this->header($sheet, 'B2');

        $column = self::FIRST_DAY_COLUMN;
        foreach (array_keys($report->days) as $date) {
            $cell = Coordinate::stringFromColumnIndex($column).'2';
            $sheet->setCellValue($cell, (int) substr($date, 8, 2));
            $this->header($sheet, $cell);
            $column++;
        }

        $rows = [];
        $row = 3;
        foreach ($metrics as $metric) {
            $sheet->setCellValue("B{$row}", $metric->label());
            $column = self::FIRST_DAY_COLUMN;

            foreach ($report->days as $values) {
                $value = $values[$metric->value];
                $cell = Coordinate::stringFromColumnIndex($column).$row;

                if ($value !== 0) {
                    $sheet->setCellValue($cell, $metric->isMoney() ? $value / 100 : $value);
                }

                if ($metric->isMoney()) {
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('"R$" #,##0.00');
                }

                $column++;
            }

            $rows[$metric->value] = $row++;
        }

        return $rows;
    }

    /**
     * @param  list<Metric>  $metrics
     * @param  array<string, int>  $dayRows
     * @return array<string, int> metric => linha da tabela semanal
     */
    private function writeWeeks(Worksheet $sheet, MonthReport $report, array $metrics, array $dayRows, int $startRow): array
    {
        $sheet->setCellValue("B{$startRow}", 'Semana');
        $this->header($sheet, "B{$startRow}");

        foreach ($report->weeks as $index => $week) {
            $cell = Coordinate::stringFromColumnIndex(3 + $index).$startRow;
            $sheet->setCellValue($cell, "{$week['label']} ({$week['start']->day}–{$week['end']->day})");
            $this->header($sheet, $cell);
        }

        $rows = [];
        $row = $startRow + 1;
        foreach ($metrics as $metric) {
            $sheet->setCellValue("B{$row}", $metric->label());

            foreach ($report->weeks as $index => $week) {
                $from = Coordinate::stringFromColumnIndex(self::FIRST_DAY_COLUMN + $week['start']->day - 1);
                $to = Coordinate::stringFromColumnIndex(self::FIRST_DAY_COLUMN + $week['end']->day - 1);
                $cell = Coordinate::stringFromColumnIndex(3 + $index).$row;
                $sheet->setCellValue($cell, "=SUM({$from}{$dayRows[$metric->value]}:{$to}{$dayRows[$metric->value]})");

                if ($metric->isMoney()) {
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('"R$" #,##0.00');
                }
            }

            $rows[$metric->value] = $row++;
        }

        return $rows;
    }

    /**
     * @param  list<Metric>  $metrics
     * @param  array<string, int>  $weekRows
     */
    private function writeCompiled(Worksheet $sheet, MonthReport $report, array $metrics, array $weekRows, int $startRow, bool $includeMoney): void
    {
        $sheet->setCellValue("B{$startRow}", 'Compilado');
        $sheet->setCellValue("C{$startRow}", 'Total');
        $this->header($sheet, "B{$startRow}");
        $this->header($sheet, "C{$startRow}");

        $lastWeekColumn = Coordinate::stringFromColumnIndex(2 + count($report->weeks));
        $row = $startRow + 1;
        $totalCell = [];

        foreach ($metrics as $metric) {
            $sheet->setCellValue("B{$row}", $metric->label());
            $sheet->setCellValue("C{$row}", "=SUM(C{$weekRows[$metric->value]}:{$lastWeekColumn}{$weekRows[$metric->value]})");

            if ($metric->isMoney()) {
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('"R$" #,##0.00');
            }

            $totalCell[$metric->value] = "C{$row}";
            $row++;
        }

        $row++;
        $sales = "({$totalCell[Metric::SalesNew->value]}+{$totalCell[Metric::SalesFollowUp->value]})";
        $ratios = [
            ['Vendas Total', "={$sales}", false],
            ['Taxa de resposta', $this->safeDivide($totalCell[Metric::Responses->value], $totalCell[Metric::Welcomes->value]), true],
            ['No-show %', $this->safeDivide($totalCell[Metric::NoShows->value], $totalCell[Metric::Scheduled->value]), true],
            ['% Vendas N.', $this->safeDivide($totalCell[Metric::SalesNew->value], $sales), true],
            ['% Vendas FUP', $this->safeDivide($totalCell[Metric::SalesFollowUp->value], $sales), true],
            ['Conversão', $this->safeDivide($sales, $totalCell[Metric::Attended->value]), true],
        ];

        if ($includeMoney) {
            $ratios[] = ['Equivalência Caixa/Bruto', $this->safeDivide($totalCell[Metric::CashRevenue->value], $totalCell[Metric::GrossRevenue->value]), true];
        }

        foreach ($ratios as [$label, $formula, $isPercent]) {
            $sheet->setCellValue("B{$row}", $label);
            $sheet->setCellValue("C{$row}", $formula);

            if ($isPercent) {
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.0%');
            }

            $row++;
        }

        $sheet->setCellValue('B'.($row + 1), 'Taxas sem base (divisor zero) aparecem como "—".');
    }

    private function safeDivide(string $numerator, string $denominator): string
    {
        return "=IF({$denominator}=0,\"—\",{$numerator}/{$denominator})";
    }

    private function header(Worksheet $sheet, string $cell): void
    {
        $sheet->getStyle($cell)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF7D0300');
    }
}
