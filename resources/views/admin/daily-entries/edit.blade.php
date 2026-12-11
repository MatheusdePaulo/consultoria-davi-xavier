@extends('layouts.admin')

@section('title', 'Registro do dia')

@section('content')
    <h1 class="adm-title">Registro do dia</h1>
    <p class="adm-muted mt-1 mb-5">Lance aqui só o que <strong class="text-white">não</strong> foi registrado nos leads — mudanças de etapa e vendas já entram sozinhas.</p>

    @if ($missing->isNotEmpty())
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            Sem lançamento nos últimos dias:
            @foreach ($missing as $day)
                <a href="{{ route('admin.daily-entries.edit', ['data' => $day->toDateString()]) }}" class="font-semibold underline">{{ $day->format('d/m') }}</a>{{ $loop->last ? '.' : ',' }}
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
        <form method="POST" action="{{ route('admin.daily-entries.update', $date->toDateString()) }}" class="adm-card adm-card-accent flex flex-col gap-4">
            @csrf
            @method('PUT')
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="adm-subtitle">{{ ucfirst($date->translatedFormat('l, d \d\e F')) }}</h2>
                    @if ($entry?->imported)
                        <p class="mt-1 text-xs text-sky-300">Este dia veio da planilha antiga.</p>
                    @endif
                </div>
                <div>
                    <label for="f-day" class="sr-only">Escolher outro dia</label>
                    <input id="f-day" type="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" class="adm-input !h-10 !w-auto text-sm [color-scheme:dark]"
                           onchange="window.location = '{{ route('admin.daily-entries.edit') }}?data=' + this.value">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-admin.field name="welcomes" label="Boas-vindas enviadas" type="number" min="0" inputmode="numeric" :value="$entry->welcomes ?? 0" required />
                <x-admin.field name="responses" label="Respostas recebidas" type="number" min="0" inputmode="numeric" :value="$entry->responses ?? 0" required />
            </div>
            @if ($canSeeMoney)
                <x-admin.field name="cash_revenue" label="Faturamento de caixa do dia (R$)" inputmode="decimal" placeholder="0,00"
                               :value="$entry && $entry->cash_revenue_cents ? number_format($entry->cash_revenue_cents / 100, 2, ',', '.') : ''"
                               hint="Só outros recebimentos: parcelas marcadas como pagas em Alunos já entram sozinhas no caixa." />
            @endif
            <div>
                <label for="f-notes" class="adm-label">Observações</label>
                <textarea id="f-notes" name="notes" rows="2" maxlength="500" class="adm-input">{{ old('notes', $entry?->notes) }}</textarea>
            </div>
            <div><button type="submit" class="adm-btn">Salvar dia</button></div>
        </form>

        <section class="adm-card">
            <h2 class="adm-subtitle">Últimos 14 dias</h2>
            <ul class="mt-3 flex flex-col divide-y divide-white/5 text-sm">
                @foreach ($recentDays as $day)
                    @php $row = $recent->get($day->toDateString()); @endphp
                    <li>
                        <a href="{{ route('admin.daily-entries.edit', ['data' => $day->toDateString()]) }}"
                           @class(['flex items-center justify-between gap-3 py-2 hover:text-white', 'text-white font-semibold' => $day->isSameDay($date)])>
                            <span>{{ $day->format('d/m') }} <span class="text-xs text-davi-silver">{{ $day->translatedFormat('D') }}</span></span>
                            @if ($row)
                                <span class="text-xs text-davi-silver">{{ $row->welcomes }} BV · {{ $row->responses }} resp.</span>
                            @else
                                <span class="text-xs {{ $day->isToday() ? 'text-davi-silver' : 'text-amber-300' }}">{{ $day->isToday() ? 'hoje' : 'sem lançamento' }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
