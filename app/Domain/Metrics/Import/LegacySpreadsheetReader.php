<?php

namespace App\Domain\Metrics\Import;

use App\Domain\Core\Support\Money;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Support\MonthReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Lê a planilha antiga "Acompanhamento Mensal" (uma aba por mês).
 *
 * Só usa os números DIGITADOS na grade diária (coluna B = indicador, coluna C = dia 1, D = dia 2…)
 * e a tabela "Fechamento/FUP". As fórmulas da planilha são ignoradas — elas tinham erros
 * (soma na linha errada, valor fixo, fórmula faltando, no-show dividido duas vezes) e o painel recalcula tudo.
 * A linha de datas também não é usada para posicionar os dias: na planilha original várias datas
 * apontam para outro mês, então o dia é sempre a posição da coluna. Divergências viram avisos.
 */
class LegacySpreadsheetReader
{
    private const FIRST_DAY_COLUMN = 3;   // C

    /**
     * Rótulo da coluna B (normalizado) → indicador. Inclui os erros de digitação da planilha original.
     *
     * @var array<string, Metric>
     */
    private const LABELS = [
        'boas vindas' => Metric::Welcomes,
        'boas vinda' => Metric::Welcomes,
        'respostas' => Metric::Responses,
        'repostas' => Metric::Responses,
        'agendado' => Metric::Scheduled,
        'agendados' => Metric::Scheduled,
        'realizado' => Metric::Attended,
        'no show' => Metric::NoShows,
        'vendas' => Metric::SalesNew,
        'vendas fup' => Metric::SalesFollowUp,
        'fat bruto' => Metric::GrossRevenue,
        'fat caixa' => Metric::CashRevenue,
    ];

    private const MONTHS = [
        'janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6,
        'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12,
    ];

    /**
     * @return list<LegacyMonth>
     */
    public function read(string $path, ?int $year = null, ?int $month = null): array
    {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $months = [];
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $parsed = $this->readSheet($sheet, $year, $month);

            if ($parsed !== null) {
                $months[] = $parsed;
            }
        }

        $spreadsheet->disconnectWorksheets();

        if ($months === []) {
            throw new RuntimeException('Nenhuma aba com a grade diária (Boas-vindas, Vendas…) foi encontrada na planilha.');
        }

        return $months;
    }

    private function readSheet(Worksheet $sheet, ?int $year, ?int $month): ?LegacyMonth
    {
        $warnings = [];
        $labelRows = [];
        $dateRow = null;
        $highestRow = min($sheet->getHighestDataRow(), 200);

        for ($row = 1; $row <= $highestRow; $row++) {
            $label = $this->normalize($sheet->getCell([2, $row])->getValue());

            if ($label === 'semana') {
                break;   // daqui para baixo é a tabela semanal (fórmulas): não interessa
            }

            if (isset(self::MONTHS[$label]) && $dateRow === null) {
                $dateRow = $row;
                $month ??= self::MONTHS[$label];
            }

            if (isset(self::LABELS[$label]) && ! isset($labelRows[self::LABELS[$label]->value])) {
                $labelRows[self::LABELS[$label]->value] = $row;
            }
        }

        if ($labelRows === []) {
            return null;
        }

        $month ??= self::MONTHS[$this->normalize($sheet->getTitle())] ?? null;

        if ($month === null) {
            throw new RuntimeException("Não deu para saber o mês da aba \"{$sheet->getTitle()}\". Informe o mês na importação.");
        }

        $year ??= $this->guessYear($sheet, $dateRow) ?? (int) now()->year;
        $first = CarbonImmutable::create($year, $month, 1);

        foreach (Metric::cases() as $metric) {
            if (! isset($labelRows[$metric->value])) {
                $warnings[] = "A linha \"{$metric->label()}\" não foi encontrada: o mês fica com zero nesse indicador.";
            }
        }

        $days = [];
        for ($day = 1; $day <= $first->daysInMonth; $day++) {
            $values = MonthReport::emptyRow();
            $column = self::FIRST_DAY_COLUMN + $day - 1;

            foreach ($labelRows as $metric => $row) {
                $raw = $sheet->getCell([$column, $row])->getValue();

                if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                    continue;
                }

                $values[$metric] = Metric::from($metric)->isMoney() ? Money::parse((float) $raw) : (int) round((float) $raw);
            }

            $days[$first->setDay($day)->toDateString()] = $values;
        }

        if ($dateRow !== null) {
            $wrong = $this->wrongDateColumns($sheet, $dateRow, $first);

            if ($wrong !== []) {
                $warnings[] = 'Na linha de datas, '.count($wrong).' coluna(s) têm data de outro mês ('.implode(', ', array_slice($wrong, 0, 8)).(count($wrong) > 8 ? '…' : '').'). Os dias foram lidos pela posição da coluna (C = dia 1).';
            }
        }

        return new LegacyMonth($sheet->getTitle(), $first, $days, $this->readLeads($sheet), $warnings);
    }

    /**
     * @return list<string> ex.: "T (dia 18: 18/04/2026)"
     */
    private function wrongDateColumns(Worksheet $sheet, int $dateRow, CarbonImmutable $first): array
    {
        $wrong = [];

        for ($day = 1; $day <= $first->daysInMonth; $day++) {
            $column = self::FIRST_DAY_COLUMN + $day - 1;
            $raw = $sheet->getCell([$column, $dateRow])->getValue();

            if (! is_numeric($raw)) {
                continue;
            }

            $date = CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $raw));

            if (! $date->isSameDay($first->setDay($day))) {
                $wrong[] = Coordinate::stringFromColumnIndex($column)." (dia {$day}: {$date->format('d/m/Y')})";
            }
        }

        return $wrong;
    }

    private function guessYear(Worksheet $sheet, ?int $dateRow): ?int
    {
        if ($dateRow === null) {
            return null;
        }

        $years = [];
        for ($column = self::FIRST_DAY_COLUMN; $column < self::FIRST_DAY_COLUMN + 31; $column++) {
            $raw = $sheet->getCell([$column, $dateRow])->getValue();

            if (is_numeric($raw)) {
                $year = (int) ExcelDate::excelToDateTimeObject((float) $raw)->format('Y');
                $years[$year] = ($years[$year] ?? 0) + 1;
            }
        }

        if ($years === []) {
            return null;
        }

        arsort($years);

        return array_key_first($years);
    }

    /**
     * Tabela "Fechamento/FUP": Nome, Telefone, Instagram, Potencial, Próximo passo, Objeção.
     *
     * @return list<array{name: string, phone: ?string, instagram: ?string, potential: ?string, next_step: ?string, objection: ?string}>
     */
    private function readLeads(Worksheet $sheet): array
    {
        $highestRow = min($sheet->getHighestDataRow(), 1000);
        $highestColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 40);
        $headerRow = null;
        $columns = [];

        for ($row = 1; $row <= $highestRow && $headerRow === null; $row++) {
            for ($column = 1; $column <= $highestColumn; $column++) {
                if ($this->normalize($sheet->getCell([$column, $row])->getValue()) === 'nome') {
                    $headerRow = $row;
                    break;
                }
            }
        }

        if ($headerRow === null) {
            return [];
        }

        $map = ['nome' => 'name', 'telefone' => 'phone', 'instagram' => 'instagram', 'potencial' => 'potential', 'proximo passo' => 'next_step', 'objecao' => 'objection'];
        for ($column = 1; $column <= $highestColumn; $column++) {
            $header = $this->normalize($sheet->getCell([$column, $headerRow])->getValue());

            if (isset($map[$header])) {
                $columns[$map[$header]] = $column;
            }
        }

        $leads = [];
        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $name = trim((string) $sheet->getCell([$columns['name'], $row])->getValue());

            if ($name === '') {
                break;
            }

            $lead = ['name' => Str::limit($name, 120, '')];
            foreach (['phone', 'instagram', 'potential', 'next_step', 'objection'] as $field) {
                $value = isset($columns[$field]) ? trim((string) $sheet->getCell([$columns[$field], $row])->getValue()) : '';
                $lead[$field] = $value === '' ? null : Str::limit($value, 190, '');
            }

            $leads[] = $lead;
        }

        return $leads;
    }

    private function normalize(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $text = Str::lower(Str::ascii(trim($value)));
        $text = str_replace(['.', '-', '/'], [' ', ' ', ' '], $text);

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }
}
