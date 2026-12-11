@extends('layouts.admin')

@section('title', 'Alunos')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Alunos</h1>
            <p class="adm-muted mt-1">{{ $students->total() }} aluno(s) {{ array_filter($filters) ? 'no filtro' : 'no total' }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('manage-settings')
                <a href="{{ route('admin.plans.index') }}" class="adm-btn-ghost">Planos</a>
            @endcan
            <a href="{{ route('admin.students.create') }}" class="adm-btn">+ Novo aluno</a>
        </div>
    </div>

    {{-- Visões rápidas --}}
    @php $view = $filters['view'] ?? null; @endphp
    <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Visões">
        <a href="{{ route('admin.students.index') }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $view === null, 'border border-white/15 hover:border-white/40' => $view !== null])>Todos</a>
        <a href="{{ route('admin.students.index', ['view' => 'renewals']) }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $view === 'renewals', 'border border-white/15 hover:border-white/40' => $view !== 'renewals'])>
            Renovações <span @class(['ml-1 rounded-full px-1.5 text-xs', 'bg-amber-500/20 text-amber-200' => $renewalCount > 0 && $view !== 'renewals'])>{{ $renewalCount }}</span>
        </a>
        @if ($canSeeMoney)
            <a href="{{ route('admin.students.index', ['view' => 'overdue']) }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $view === 'overdue', 'border border-white/15 hover:border-white/40' => $view !== 'overdue'])>
                Em atraso <span @class(['ml-1 rounded-full px-1.5 text-xs', 'bg-amber-500/20 text-amber-200' => $overdueCount > 0 && $view !== 'overdue'])>{{ $overdueCount }}</span>
            </a>
        @endif
    </nav>

    <form method="GET" class="adm-card mb-4 grid gap-3 !p-4 sm:grid-cols-[1fr_200px_auto] sm:items-end">
        @if ($view)
            <input type="hidden" name="view" value="{{ $view }}">
        @endif
        <div>
            <label for="f-q" class="adm-label">Buscar</label>
            <input id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nome, telefone, e-mail ou @" class="adm-input">
        </div>
        <div>
            <label for="f-status" class="adm-label">Situação</label>
            <select id="f-status" name="status" class="adm-input">
                <option value="">Todas</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="adm-btn h-12">Filtrar</button>
    </form>

    <ul class="grid grid-cols-1 gap-2 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($students as $student)
            @php $current = $student->currentMembership; @endphp
            <li>
                <a href="{{ route('admin.students.show', $student) }}" class="adm-card flex h-full items-center gap-4 !p-4 transition-colors hover:border-white/25">
                    @if ($student->latestResult)
                        <img src="{{ route('admin.results.file', [$student->latestResult, 'antes']) }}" alt="" loading="lazy" class="h-12 w-16 shrink-0 rounded-lg bg-black object-cover">
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-davi-red/20 font-bold text-white">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-white">{{ $student->name }}</p>
                        <p class="truncate text-sm text-davi-silver">
                            {{ $current ? $current->plan_name.' · até '.$current->ends_on->format('d/m/Y') : 'Sem período aberto' }}
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <span class="adm-badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span>
                        @if ($current && $student->status === \App\Domain\Students\Enums\StudentStatus::Active)
                            @php $days = $current->daysLeft(); @endphp
                            @if ($days < 0)
                                <span class="adm-badge bg-red-500/15 text-red-300">Venceu há {{ abs($days) }}d</span>
                            @elseif ($days <= $noticeDays)
                                <span class="adm-badge bg-amber-500/15 text-amber-300">Vence em {{ $days }}d</span>
                            @endif
                        @endif
                    </div>
                </a>
            </li>
        @empty
            <li class="adm-card adm-muted md:col-span-2 2xl:col-span-3">
                @if ($view === 'renewals')
                    Nenhum aluno com período acabando nos próximos {{ $noticeDays }} dias.
                @elseif ($view === 'overdue')
                    Nenhuma parcela em atraso. 🎉
                @else
                    Nenhum aluno encontrado. Cadastre a partir de um lead com venda ou em "+ Novo aluno".
                @endif
            </li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $students->links('admin.partials.pagination') }}</div>
@endsection
