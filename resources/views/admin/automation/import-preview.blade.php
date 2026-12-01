@extends('layouts.admin')

@section('title', 'Conferir importação')

@php use App\Domain\Metrics\Enums\Metric; @endphp

@section('content')
    <a href="{{ route('admin.automation.edit') }}" class="text-sm text-davi-silver hover:text-white">← Automação</a>
    <h1 class="adm-title mt-2">Conferir antes de importar</h1>
    <p class="adm-muted mt-1 mb-6">Só os números digitados na grade diária são usados. As fórmulas da planilha antiga são ignoradas e recalculadas certas.</p>

    @foreach ($months as $legacy)
        <section class="adm-card mb-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="adm-subtitle">Aba "{{ $legacy->sheetName }}" → {{ $legacy->month->translatedFormat('F \d\e Y') }}</h2>
                @if (($existing[$legacy->month->format('Y-m')] ?? 0) > 0)
                    <span class="adm-badge bg-amber-500/15 text-amber-300">Este mês já tem {{ $existing[$legacy->month->format('Y-m')] }} dia(s) lançado(s) — serão substituídos</span>
                @endif
            </div>

            @foreach ($legacy->warnings as $warning)
                <p class="mt-3 rounded-lg bg-amber-500/10 px-3 py-2 text-sm text-amber-200">{{ $warning }}</p>
            @endforeach

            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach (Metric::cases() as $metric)
                    <div class="rounded-xl bg-white/5 px-3 py-2.5">
                        <dt class="text-xs text-davi-silver">{{ $metric->label() }}</dt>
                        <dd class="mt-0.5 font-semibold text-white">{{ $metric->format($legacy->total($metric)) }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 overflow-x-auto">
                <table class="adm-table min-w-[560px]">
                    <thead><tr><th>Dia</th>@foreach (Metric::cases() as $metric)<th class="text-right">{{ $metric->label() }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($legacy->days as $date => $values)
                            @continue(array_filter($values) === [])
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($date)->format('d/m') }}</td>
                                @foreach (Metric::cases() as $metric)
                                    <td class="text-right tabular-nums {{ $values[$metric->value] ? 'text-white' : 'text-white/25' }}">{{ $values[$metric->value] ? $metric->format($values[$metric->value]) : '·' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($legacy->leads !== [])
                <h3 class="mt-5 text-sm font-semibold text-white">Leads da tabela "Fechamento/FUP" ({{ count($legacy->leads) }}) — entram na etapa FUP</h3>
                <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach ($legacy->leads as $lead)
                        <li class="rounded-xl bg-white/5 px-3 py-2 text-sm">
                            <span class="font-semibold text-white">{{ $lead['name'] }}</span>
                            <span class="block text-xs text-davi-silver">{{ $lead['phone'] ?? 'sem telefone' }} · {{ $lead['potential'] ?? 'sem potencial' }} · {{ $lead['next_step'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <form method="POST" action="{{ route('admin.automation.import.update') }}" class="flex flex-wrap gap-3">
        @csrf
        @method('PUT')
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <button type="submit" class="adm-btn">Confirmar e importar</button>
        <a href="{{ route('admin.automation.edit') }}" class="adm-btn-ghost">Cancelar</a>
    </form>
@endsection
