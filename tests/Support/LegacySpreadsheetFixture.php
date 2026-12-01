<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Recria, célula por célula, a aba "Abril" da planilha antiga — com os MESMOS erros:
 * datas de outro mês na linha 2, "Repostas"/"Boas vinda", G17 somando a linha errada,
 * C19 digitado à mão, D22 sem fórmula e o No-show dividido duas vezes.
 * (A planilha real do cliente não vai para o repositório.)
 */
final class LegacySpreadsheetFixture
{
    public static function april(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Abril');

        // Linha 2: dias 1..30, mas com datas de OUTUBRO, exceto T, Y, AA, AC, AE (abril) — como no original.
        $sheet->setCellValue('B2', 'Abril');
        $april = ['T' => 18, 'Y' => 23, 'AA' => 25, 'AC' => 27, 'AE' => 29];
        for ($day = 1; $day <= 30; $day++) {
            $column = Coordinate::stringFromColumnIndex(2 + $day);
            $month = isset($april[$column]) ? 4 : 10;
            $sheet->setCellValue("{$column}2", ExcelDate::formattedPHPToExcel(2026, $month, $day));
        }

        foreach ([3 => 'Boas vindas', 4 => 'Repostas', 5 => 'Agendado', 6 => 'Realizado', 7 => 'No-show', 8 => 'Vendas', 9 => 'Vendas FUP', 10 => 'Fat. Bruto', 11 => 'Fat. Caixa'] as $row => $label) {
            $sheet->setCellValue("B{$row}", $label);
        }

        // Números digitados (54 boas-vindas, venda nova dia 2, venda FUP dia 6, caixa R$ 1.850 dia 8)
        foreach (['F3' => 1, 'G3' => 1, 'J3' => 2, 'K3' => 4, 'M3' => 6, 'O3' => 12, 'Q3' => 1, 'U3' => 1, 'W3' => 7, 'X3' => 3, 'AD3' => 16, 'D8' => 1, 'H9' => 1, 'J11' => 1850] as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Tabela semanal com os erros originais
        $sheet->setCellValue('B13', 'Semana');
        $sheet->setCellValue('B14', 'Boas vindas');
        $sheet->setCellValue('B17', 'Realizado');
        $sheet->setCellValue('G17', '=SUM(AB4:AF5)');   // devia ser AB6:AF6
        $sheet->setCellValue('B19', 'Vendas');
        $sheet->setCellValue('C19', 1);                  // valor fixo no lugar da fórmula
        $sheet->setCellValue('B26', 'Boas vinda');
        $sheet->setCellValue('C29', '=SUM(C18:G18)/SUM(C15:G15)');
        $sheet->setCellValue('C30', '=C29/C27');         // no-show dividido duas vezes

        // Tabela de leads
        $sheet->setCellValue('C44', 'Fechamento/FUP');
        foreach (['C45' => 'Nome', 'D45' => 'Telefone', 'F45' => 'Instagram', 'G45' => 'Potencial', 'H45' => 'Próximo passo', 'L45' => 'Objeção'] as $cell => $header) {
            $sheet->setCellValue($cell, $header);
        }
        foreach (['C46' => 'Juan', 'D46' => 2299999999, 'F46' => '@juan', 'G46' => 'Alto', 'H46' => 'Marcar call para o fechamento', 'L46' => 'Insegurança, medo de não conseguir'] as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $path = tempnam(sys_get_temp_dir(), 'legacy').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
