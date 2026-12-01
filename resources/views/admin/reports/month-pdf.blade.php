<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Acompanhamento {{ $report->month->format('m/Y') }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 2px; color: #7D0300; }
        h2 { font-size: 10.5px; margin: 14px 0 5px; color: #7D0300; }
        p.meta { margin: 0 0 8px; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 2px 3px; text-align: right; }
        th { background: #7D0300; color: #fff; font-weight: bold; }
        td.label, th.label { text-align: left; white-space: nowrap; }
        td.zero { color: #bbb; }
        .compiled td { font-size: 10px; padding: 4px 6px; }
        .note { margin-top: 10px; color: #666; font-size: 8px; }
    </style>
</head>
<body>
    <h1>TEAM DXavier · Acompanhamento de {{ $report->month->translatedFormat('F \d\e Y') }}</h1>
    <p class="meta">Gerado em {{ now()->format('d/m/Y H:i') }} · calculado a partir de leads, vendas e registros do dia.</p>

    <h2>Por dia</h2>
    <table>
        <tr>
            <th class="label">Indicador</th>
            @foreach (array_keys($report->days) as $date)<th>{{ (int) substr($date, 8, 2) }}</th>@endforeach
        </tr>
        @foreach ($metrics as $metric)
            <tr>
                <td class="label">{{ $metric->label() }}</td>
                @foreach ($report->days as $values)
                    @php $value = $values[$metric->value]; @endphp
                    <td class="{{ $value === 0 ? 'zero' : '' }}">{{ $value === 0 ? '·' : ($metric->isMoney() ? number_format($value / 100, 0, ',', '.') : $value) }}</td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <h2>Por semana</h2>
    <table>
        <tr>
            <th class="label">Indicador</th>
            @foreach ($report->weeks as $week)<th>{{ $week['label'] }} ({{ $week['start']->day }}–{{ $week['end']->day }})</th>@endforeach
            <th>Total</th>
        </tr>
        @foreach ($metrics as $metric)
            <tr>
                <td class="label">{{ $metric->label() }}</td>
                @foreach ($report->weeks as $week)<td>{{ $metric->format($week['totals'][$metric->value]) }}</td>@endforeach
                <td><strong>{{ $metric->format($report->total($metric)) }}</strong></td>
            </tr>
        @endforeach
    </table>

    @php $i = $report->indicators; $pct = fn (?float $r): string => \App\Domain\Metrics\Support\Indicators::percent($r); @endphp
    <h2>Compilado</h2>
    <table class="compiled" style="width: 55%">
        <tr><td class="label">Vendas total</td><td>{{ $i->salesTotal }}</td><td class="label">Taxa de resposta</td><td>{{ $pct($i->responseRate) }}</td></tr>
        <tr><td class="label">% Vendas novas</td><td>{{ $pct($i->salesNewShare) }}</td><td class="label">No-show %</td><td>{{ $pct($i->noShowRate) }}</td></tr>
        <tr><td class="label">% Vendas FUP</td><td>{{ $pct($i->salesFollowUpShare) }}</td><td class="label">Conversão (vendas ÷ realizado)</td><td>{{ $pct($i->conversion) }}</td></tr>
        @if ($includeMoney)
            <tr><td class="label">Fat. Bruto</td><td>{{ \App\Domain\Core\Support\Money::format($report->total(\App\Domain\Metrics\Enums\Metric::GrossRevenue)) }}</td><td class="label">Equivalência caixa ÷ bruto</td><td>{{ $pct($i->cashToGross) }}</td></tr>
        @endif
    </table>
    <p class="note">"—" = sem base para calcular (divisor zero). Valores diários em dinheiro estão em reais, sem centavos.</p>
</body>
</html>
