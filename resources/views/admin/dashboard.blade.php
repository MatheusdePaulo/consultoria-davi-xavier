@extends('layouts.admin')

@section('title', 'Visão geral')

@php
    use App\Domain\Metrics\Enums\Metric;
    use App\Domain\Metrics\Support\Indicators;
    $indicators = $report->indicators;
    $previousIndicators = $previous->indicators;
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-davi-red">Visão geral</p>
            <h1 class="adm-title mt-1">{{ ucfirst($month->translatedFormat('F \d\e Y')) }}</h1>
            <p class="adm-muted mt-1">Calculado dos leads, vendas e registros do dia — nada digitado à mão.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.month-picker :month="$month" route="admin.dashboard" />
            <a href="{{ route('admin.reports.month', ['format' => 'pdf', 'mes' => $month->format('Y-m')]) }}" class="adm-btn-ghost !h-10">PDF</a>
            <a href="{{ route('admin.reports.month', ['format' => 'xlsx', 'mes' => $month->format('Y-m')]) }}" class="adm-btn-ghost !h-10">XLSX</a>
        </div>
    </div>

    {{-- KPIs do mês x mês anterior --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($kpis as $metric)
            @php
                $value = $report->total($metric);
                $before = $previous->total($metric);
                $delta = $value - $before;
                $better = $metric === Metric::NoShows ? $delta < 0 : $delta > 0;
            @endphp
            <div class="adm-card !p-4">
                <p class="text-xs text-davi-silver">{{ $metric->label() }}</p>
                <p class="mt-1.5 font-title text-xl text-white sm:text-2xl">{{ $metric->format($value) }}</p>
                <p @class(['mt-1 text-[11px]', 'text-emerald-300' => $delta !== 0 && $better, 'text-amber-300' => $delta !== 0 && ! $better, 'text-davi-silver' => $delta === 0])>
                    @if ($delta === 0)
                        = mês anterior
                    @else
                        {{ $delta > 0 ? '▲' : '▼' }} {{ $metric->format(abs($delta)) }} vs. mês anterior
                    @endif
                </p>
            </div>
        @endforeach
    </div>

    {{-- Indicadores (compilado) --}}
    <div class="adm-card mt-4">
        <h2 class="adm-subtitle">Indicadores</h2>
        <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-7">
            @foreach (array_filter([
                ['Vendas total', (string) $indicators->salesTotal, (string) $previousIndicators->salesTotal],
                ['Taxa de resposta', Indicators::percent($indicators->responseRate), Indicators::percent($previousIndicators->responseRate)],
                ['No-show %', Indicators::percent($indicators->noShowRate), Indicators::percent($previousIndicators->noShowRate)],
                ['Conversão (vendas ÷ realizado)', Indicators::percent($indicators->conversion), Indicators::percent($previousIndicators->conversion)],
                ['% Vendas novas', Indicators::percent($indicators->salesNewShare), Indicators::percent($previousIndicators->salesNewShare)],
                ['% Vendas FUP', Indicators::percent($indicators->salesFollowUpShare), Indicators::percent($previousIndicators->salesFollowUpShare)],
                $canSeeMoney ? ['Equivalência caixa ÷ bruto', Indicators::percent($indicators->cashToGross), Indicators::percent($previousIndicators->cashToGross)] : null,
            ]) as [$label, $value, $before])
                <div>
                    <dt class="text-xs text-davi-silver">{{ $label }}</dt>
                    <dd class="mt-0.5 text-lg font-semibold text-white">{{ $value }}</dd>
                    <dd class="text-[11px] text-davi-silver">Mês anterior: {{ $before }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 text-[11px] text-davi-silver">"—" = sem base para calcular (por exemplo, nenhum agendamento no mês).</p>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        {{-- Funil --}}
        <div class="adm-card">
            <h2 class="adm-subtitle">Funil do mês</h2>
            @php
                $steps = collect($funnel)->map(fn (Metric $metric): array => ['label' => $metric->label(), 'value' => $report->total($metric)])
                    ->push(['label' => 'Vendas (total)', 'value' => $indicators->salesTotal]);
                $top = max(1, $steps->max('value'));
            @endphp
            <ol class="mt-4 flex flex-col gap-2.5">
                @foreach ($steps as $step)
                    <li>
                        <div class="mb-1 flex justify-between text-sm"><span>{{ $step['label'] }}</span><span class="font-semibold text-white">{{ number_format($step['value'], 0, ',', '.') }}</span></div>
                        <div class="h-2.5 rounded-full bg-white/5"><div class="h-full rounded-full bg-gradient-to-r from-davi-red-dark to-davi-red" style="width: {{ max($step['value'] > 0 ? 3 : 0, round($step['value'] / $top * 100)) }}%"></div></div>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Metas --}}
        <div class="adm-card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="adm-subtitle">Metas do mês</h2>
                @can('manage-settings')
                    <a href="{{ route('admin.automation.edit', ['mes' => $month->format('Y-m')]) }}" class="text-sm text-davi-red hover:underline">Definir metas</a>
                @endcan
            </div>
            @forelse ($goals as $goal)
                <div class="mt-4">
                    <div class="mb-1 flex flex-wrap justify-between gap-x-3 text-sm">
                        <span>{{ $goal['metric']->label() }}</span>
                        <span class="text-white">{{ $goal['metric']->format($goal['actual']) }} <span class="text-davi-silver">/ {{ $goal['metric']->format($goal['target']) }}</span></span>
                    </div>
                    <div class="h-2.5 rounded-full bg-white/5"><div @class(['h-full rounded-full', 'bg-amber-400' => $goal['behind'], 'bg-emerald-400' => ! $goal['behind']]) style="width: {{ round($goal['ratio'] * 100) }}%"></div></div>
                    @if ($goal['behind'])
                        <p class="mt-1 text-xs text-amber-300">Abaixo do ritmo: para bater a meta, o esperado até hoje era {{ $goal['metric']->format($goal['expected']) }}.</p>
                    @endif
                </div>
            @empty
                <p class="adm-muted mt-3">Nenhuma meta definida para este mês.</p>
            @endforelse
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2" x-data="{ metric: 'welcomes' }">
        <div class="adm-card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="adm-subtitle">Por dia</h2>
                <select x-model="metric" class="adm-input !h-9 !w-auto !px-3 text-sm" aria-label="Indicador do gráfico">
                    @foreach ($kpis as $metric)
                        <option value="{{ $metric->value }}">{{ $metric->label() }}</option>
                    @endforeach
                </select>
            </div>
            @foreach ($kpis as $metric)
                <div x-show="metric === '{{ $metric->value }}'" @if (! $loop->first) x-cloak @endif class="mt-3">
                    <x-admin.line-chart :series="$report->series($metric)" :label="$metric->label()" :money="$metric->isMoney()" />
                </div>
            @endforeach
        </div>

        <div class="adm-card">
            <h2 class="adm-subtitle">Por semana</h2>
            @foreach ($kpis as $metric)
                <div x-show="metric === '{{ $metric->value }}'" @if (! $loop->first) x-cloak @endif class="mt-3">
                    <x-admin.bar-chart :money="$metric->isMoney()" :bars="array_map(fn (array $week): array => ['label' => $week['label'], 'value' => $week['totals'][$metric->value]], $report->weeks)" />
                </div>
            @endforeach
            <p class="mt-2 text-[11px] text-davi-silver">O indicador segue o escolhido no gráfico por dia.</p>
        </div>
    </div>

    {{-- Tabela semanal (igual à planilha) --}}
    <div class="adm-card mt-4 overflow-x-auto !p-0">
        <table class="adm-table min-w-[640px]">
            <thead>
                <tr>
                    <th>Semana</th>
                    @foreach ($report->weeks as $week)
                        <th class="text-right">{{ $week['label'] }} <span class="block font-normal normal-case tracking-normal">{{ $week['start']->format('d') }}–{{ $week['end']->format('d') }}</span></th>
                    @endforeach
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kpis as $metric)
                    <tr>
                        <td class="whitespace-nowrap">{{ $metric->label() }}</td>
                        @foreach ($report->weeks as $week)
                            <td class="text-right tabular-nums">{{ $metric->format($week['totals'][$metric->value]) }}</td>
                        @endforeach
                        <td class="text-right font-semibold text-white tabular-nums">{{ $metric->format($report->total($metric)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
        <div class="adm-card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="adm-subtitle">FUP para hoje ou atrasado</h2>
                <a href="{{ route('admin.leads.index', ['due' => 1]) }}" class="text-sm text-davi-red hover:underline">Ver todos</a>
            </div>
            <ul class="mt-3 flex flex-col divide-y divide-white/5">
                @forelse ($followUpDue as $lead)
                    <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <a href="{{ route('admin.leads.show', $lead) }}" class="truncate text-white hover:underline">{{ $lead->name }}</a>
                        <span class="shrink-0 text-xs {{ $lead->next_followup_at->isPast() && ! $lead->next_followup_at->isToday() ? 'text-amber-300' : 'text-davi-silver' }}">{{ $lead->next_followup_at->format('d/m') }}</span>
                    </li>
                @empty
                    <li class="py-2.5 adm-muted">Nenhum follow-up pendente. {{ $openLeads }} lead(s) em aberto.</li>
                @endforelse
            </ul>
        </div>

        <div class="adm-card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="adm-subtitle">Alunos</h2>
                <a href="{{ route('admin.students.index', ['view' => 'renewals']) }}" class="text-sm text-davi-red hover:underline">Renovações</a>
            </div>
            <p class="adm-muted mt-1">
                {{ $activeStudents }} ativo(s)
                @if ($overduePayments > 0)
                    · <a href="{{ route('admin.students.index', ['view' => 'overdue']) }}" class="text-amber-300 hover:underline">{{ $overduePayments }} parcela(s) em atraso</a>
                @endif
            </p>
            <ul class="mt-2 flex flex-col divide-y divide-white/5">
                @forelse ($renewals as $student)
                    @php $days = $student->currentMembership->daysLeft(); @endphp
                    <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                        <a href="{{ route('admin.students.show', $student) }}" class="truncate text-white hover:underline">{{ $student->name }}</a>
                        <span @class(['shrink-0 text-xs', 'text-red-300' => $days < 0, 'text-amber-300' => $days >= 0])>{{ $days < 0 ? 'venceu '.$student->currentMembership->ends_on->format('d/m') : 'vence '.$student->currentMembership->ends_on->format('d/m') }}</span>
                    </li>
                @empty
                    <li class="py-2.5 adm-muted">Nenhuma renovação nos próximos dias.</li>
                @endforelse
            </ul>
        </div>

        @can('view-audit-log')
            <div class="adm-card lg:col-span-2 2xl:col-span-1">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="adm-subtitle">Atividade recente</h2>
                    <a href="{{ route('admin.audit.index') }}" class="text-sm text-davi-red hover:underline">Ver tudo</a>
                </div>
                <ul class="mt-3 flex flex-col divide-y divide-white/5">
                    @forelse ($recentActivity as $log)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2.5 text-sm">
                            <span><span class="text-white">{{ $log->user?->name ?? 'Sistema' }}</span> · {{ $log->eventLabel() }}</span>
                            <time class="text-xs text-davi-silver" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i') }}</time>
                        </li>
                    @empty
                        <li class="py-2.5 adm-muted">Nenhuma atividade ainda.</li>
                    @endforelse
                </ul>
            </div>
        @endcan
    </div>
@endsection
