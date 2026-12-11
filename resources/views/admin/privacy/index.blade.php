@extends('layouts.admin')

@section('title', 'Pedidos LGPD')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Pedidos LGPD</h1>
            <p class="adm-muted mt-1">Feitos em <a href="{{ route('privacy.request') }}" target="_blank" class="text-davi-red hover:underline">Exclusão de dados</a> no site. Prazo de resposta: {{ config('dxavier.privacy.response_days') }} dias.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[3fr_2fr]">
        <section class="adm-card">
            <h2 class="adm-subtitle">Em aberto <span class="text-davi-silver">({{ $open->count() }})</span></h2>
            <ul class="mt-3 divide-y divide-white/5">
                @forelse ($open as $item)
                    <li>
                        <a href="{{ route('admin.privacy.show', $item) }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 hover:text-white">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-white">{{ $item->name }}</span>
                                <span class="block text-xs text-davi-silver">{{ $item->kind->shortLabel() }} · {{ $item->phoneForDisplay() ?? $item->email }}</span>
                            </span>
                            <span @class(['adm-badge', 'bg-red-500/15 text-red-300' => $item->isLate(), 'bg-amber-500/15 text-amber-300' => ! $item->isLate()])>
                                {{ $item->isLate() ? 'Atrasado' : 'Responder até' }} {{ $item->due_on->format('d/m') }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 adm-muted">Nenhum pedido em aberto.</li>
                @endforelse
            </ul>
        </section>

        <section class="adm-card">
            <h2 class="adm-subtitle">Respondidos</h2>
            <ul class="mt-3 divide-y divide-white/5">
                @forelse ($closed as $item)
                    <li>
                        <a href="{{ route('admin.privacy.show', $item) }}" class="flex items-center gap-3 py-2.5 text-sm hover:text-white">
                            <span class="min-w-0 flex-1 truncate">{{ $item->name }} <span class="text-davi-silver">· {{ $item->kind->shortLabel() }}</span></span>
                            <span class="adm-badge {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                            <span class="shrink-0 text-xs text-davi-silver">{{ $item->resolved_at?->format('d/m/Y') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-3 adm-muted">Nada ainda.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
