@extends('layouts.admin')

@section('title', 'Leads & FUP')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Leads & FUP</h1>
            <p class="adm-muted mt-1">{{ $leads->total() }} lead(s) {{ array_filter($filters) ? 'no filtro' : 'no total' }}.</p>
        </div>
        <a href="{{ route('admin.leads.create') }}" class="adm-btn">+ Novo lead</a>
    </div>

    @if ($dueCount > 0 && ! ($filters['due'] ?? false))
        <a href="{{ route('admin.leads.index', ['due' => 1]) }}" class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200 hover:bg-amber-500/15">
            <span><strong>{{ $dueCount }}</strong> lead(s) com follow-up para hoje ou atrasado.</span>
            <span aria-hidden="true">→</span>
        </a>
    @endif

    <form method="GET" class="adm-card mb-4 grid gap-3 !p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto] lg:items-end" x-data>
        <div class="sm:col-span-2 lg:col-span-1">
            <label for="f-q" class="adm-label">Buscar</label>
            <input id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nome, telefone, e-mail ou @" class="adm-input">
        </div>
        <div>
            <label for="f-stage" class="adm-label">Etapa</label>
            <select id="f-stage" name="stage" class="adm-input">
                <option value="">Todas</option>
                @foreach ($stages as $stage)
                    <option value="{{ $stage->value }}" @selected(($filters['stage'] ?? null) === $stage->value)>{{ $stage->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-source" class="adm-label">Origem</label>
            <select id="f-source" name="source" class="adm-input">
                <option value="">Todas</option>
                @foreach ($sources as $source)
                    <option value="{{ $source->value }}" @selected(($filters['source'] ?? null) === $source->value)>{{ $source->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-from" class="adm-label">Entrou de</label>
            <input id="f-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="adm-input [color-scheme:dark]">
        </div>
        <div>
            <label for="f-to" class="adm-label">até</label>
            <input id="f-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="adm-input [color-scheme:dark]">
        </div>
        <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-1">
            <label class="flex items-center gap-2 text-sm whitespace-nowrap">
                <input type="checkbox" name="due" value="1" @checked($filters['due'] ?? false) class="h-4 w-4 accent-davi-red"> FUP vencido
            </label>
            <button type="submit" class="adm-btn h-12 flex-1 lg:flex-none">Filtrar</button>
        </div>
    </form>

    <ul class="grid grid-cols-1 gap-2 2xl:grid-cols-2">
        @forelse ($leads as $lead)
            <li>
                <a href="{{ route('admin.leads.show', $lead) }}" class="adm-card flex h-full flex-col gap-2 !p-4 transition-colors hover:border-white/25 sm:flex-row sm:items-center sm:gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-white">{{ $lead->name }}</p>
                        <p class="truncate text-sm text-davi-silver">
                            {{ \App\Domain\Leads\Support\Phone::format($lead->phone) ?: ($lead->instagram ?: $lead->email ?: 'Sem contato') }}
                            · {{ $lead->source->label() }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                        @if ($lead->potential)
                            <span class="adm-badge bg-white/5 text-davi-silver">Potencial {{ mb_strtolower($lead->potential->label()) }}</span>
                        @endif
                        @if ($lead->next_followup_at && $lead->stage->isOpen())
                            <span @class(['adm-badge', 'bg-amber-500/15 text-amber-300' => $lead->isFollowUpDue(), 'bg-white/5 text-davi-silver' => ! $lead->isFollowUpDue()])>FUP {{ $lead->next_followup_at->format('d/m') }}</span>
                        @endif
                        <span class="adm-badge {{ $lead->stage->badgeClasses() }}">{{ $lead->stage->label() }}</span>
                    </div>
                </a>
            </li>
        @empty
            <li class="adm-card adm-muted 2xl:col-span-2">Nenhum lead encontrado.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $leads->links('admin.partials.pagination') }}</div>
@endsection
