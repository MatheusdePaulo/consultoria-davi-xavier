@extends('layouts.admin')

@section('title', 'Visão geral')

@section('content')
    <div class="mb-6 sm:mb-8">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-davi-red">Visão geral</p>
        <h1 class="adm-title mt-1">Olá, {{ strtok(auth()->user()->name, ' ') }}!</h1>
        <p class="adm-muted mt-1">{{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</p>
    </div>

    {{-- KPIs do mês: entram na Fase 2, calculados do funil de leads (substituem a planilha) --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach (['Boas-vindas', 'Agendados', 'Vendas', 'Fat. Caixa'] as $kpi)
            <div class="adm-card !p-4">
                <p class="text-xs text-davi-silver">{{ $kpi }}</p>
                <p class="mt-2 font-title text-2xl text-white/25">—</p>
                <p class="mt-1 text-[11px] text-davi-silver">Na Fase 2</p>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="adm-card adm-card-accent lg:col-span-2">
            <h2 class="adm-subtitle">O painel está sendo montado por fases</h2>
            <p class="adm-muted mt-2">
                Esta primeira entrega traz o acesso seguro, os perfis, as configurações e a auditoria.
                Os módulos do menu marcados com a fase aparecem conforme forem entregues — começando por
                <strong class="text-white">Leads & FUP</strong> e as <strong class="text-white">métricas que substituem a planilha</strong>.
            </p>
        </div>

        <div class="adm-card">
            <h2 class="adm-subtitle">Atalhos</h2>
            <div class="mt-3 flex flex-col gap-2">
                <a href="{{ route('landing') }}" target="_blank" rel="noopener" class="adm-btn-ghost justify-start">Ver o site ↗</a>
                <a href="{{ route('admin.account.edit') }}" class="adm-btn-ghost justify-start">Trocar minha senha</a>
                @can('manage-settings')
                    <a href="{{ route('admin.settings.edit') }}" class="adm-btn-ghost justify-start">Configurações</a>
                @endcan
            </div>
        </div>
    </div>

    @can('view-audit-log')
        <div class="adm-card mt-4">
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
@endsection
