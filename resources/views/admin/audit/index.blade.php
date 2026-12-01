@extends('layouts.admin')

@section('title', 'Auditoria')

@section('content')
    <h1 class="adm-title">Auditoria</h1>
    <p class="adm-muted mt-1 mb-6">Quem fez o quê e quando. Senhas e dados de saúde nunca aparecem aqui.</p>

    <form method="GET" class="adm-card mb-4 grid gap-3 !p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <div>
            <label for="f-event" class="adm-label">Ação</label>
            <select id="f-event" name="event" class="adm-input">
                <option value="">Todas</option>
                @foreach ($events as $event)
                    <option value="{{ $event->value }}" @selected(($filters['event'] ?? null) === $event->value)>{{ $event->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-user" class="adm-label">Usuário</label>
            <select id="f-user" name="user" class="adm-input">
                <option value="">Todos</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) ($filters['user'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="adm-btn h-12">Filtrar</button>
    </form>

    <ul class="flex flex-col gap-2">
        @forelse ($logs as $log)
            <li class="adm-card !p-4" x-data="{ open: false }">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <p class="text-sm"><span class="font-semibold text-white">{{ $log->user?->name ?? 'Sistema' }}</span> · {{ $log->eventLabel() }}</p>
                    <time class="text-xs text-davi-silver" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i:s') }}</time>
                </div>
                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-davi-silver">
                    @if ($log->subject_type)
                        <span>{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</span>
                    @endif
                    @if ($log->ip_address)
                        <span>IP {{ $log->ip_address }}</span>
                    @endif
                    @if ($log->properties)
                        <button type="button" @click="open = !open" class="text-davi-red hover:underline" :aria-expanded="open">Detalhes</button>
                    @endif
                </div>
                @if ($log->properties)
                    <pre x-cloak x-show="open" class="mt-3 overflow-x-auto rounded-lg bg-white/5 p-3 text-xs text-davi-text">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @endif
            </li>
        @empty
            <li class="adm-card adm-muted">Nenhum registro encontrado.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $logs->links('admin.partials.pagination') }}</div>
@endsection
