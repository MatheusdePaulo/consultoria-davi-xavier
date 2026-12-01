<?php

namespace App\Http\Controllers\Admin\Metrics;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Export\MonthSpreadsheetExporter;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Relatório do mês em PDF ou XLSX (assistente recebe sem os valores em dinheiro).
 */
class MetricsExportController extends Controller
{
    public function __invoke(Request $request, string $format, MetricsCalculator $metrics, MonthSpreadsheetExporter $exporter, AuditLogger $audit): Response
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        $month = MonthParameter::from($request);
        $report = $metrics->month($month);
        $includeMoney = $request->user()->can('access-finance');
        $filename = 'acompanhamento-'.$month->format('Y-m').".{$format}";

        $audit->record(AuditEvent::MetricsExported, properties: ['month' => $month->format('Y-m'), 'format' => $format]);

        if ($format === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'dx').'.xlsx';
            $exporter->store($report, $path, $includeMoney);

            return response()->download($path, $filename)->deleteFileAfterSend();
        }

        $metricsList = array_values(array_filter(Metric::cases(), fn (Metric $metric): bool => $includeMoney || ! $metric->isMoney()));

        return Pdf::loadView('admin.reports.month-pdf', [
            'report' => $report,
            'metrics' => $metricsList,
            'includeMoney' => $includeMoney,
        ])->setPaper('a4', 'landscape')->download($filename);
    }
}
