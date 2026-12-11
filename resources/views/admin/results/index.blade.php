@extends('layouts.admin')

@section('title', 'Resultados')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Resultados</h1>
            <p class="adm-muted mt-1">Antes/depois. Só vai para o site o que estiver <strong class="text-white">aprovado</strong>, e só aprova quem tiver o termo assinado.</p>
        </div>
        <a href="{{ route('admin.results.create') }}" class="adm-btn">+ Novo antes/depois</a>
    </div>

    <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Filtrar por situação">
        @php $active = $filters['status'] ?? null; @endphp
        <a href="{{ route('admin.results.index') }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $active === null, 'border border-white/15 hover:border-white/40' => $active !== null])>Todos</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.results.index', ['status' => $status->value]) }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $active === $status->value, 'border border-white/15 hover:border-white/40' => $active !== $status->value])>{{ $status->label() }}</a>
        @endforeach
    </nav>

    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 min-[1800px]:grid-cols-5">
        @forelse ($results as $result)
            <li>
                <a href="{{ route('admin.results.show', $result) }}" class="adm-card group flex h-full flex-col !p-0 overflow-hidden transition-colors hover:border-white/25">
                    @if ($result->composite_path)
                        <img src="{{ route('admin.results.file', [$result, 'montagem']) }}" alt="Antes e depois — {{ $result->display_name }}" loading="lazy" class="aspect-[1095/795] w-full bg-black object-cover">
                    @else
                    <div @class(['grid gap-px bg-white/10', 'grid-cols-2' => ! $result->isSinglePhoto()])>
                        @foreach ($result->isSinglePhoto() ? ['antes' => 'Antes e depois'] : ['antes' => 'Antes', 'depois' => 'Depois'] as $file => $label)
                            <div @class(['relative bg-black', 'aspect-[3/4]' => ! $result->isSinglePhoto(), 'aspect-[3/2]' => $result->isSinglePhoto()])>
                                <img src="{{ route('admin.results.file', [$result, $file]) }}" alt="{{ $label }} — {{ $result->display_name }}" loading="lazy" class="h-full w-full object-cover">
                                <span class="absolute bottom-1.5 left-1.5 rounded bg-black/70 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white">{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                    @endif
                    <div class="flex flex-1 flex-col gap-2 p-3">
                        <p class="truncate font-semibold text-white">{{ $result->display_name }} @if ($result->period_label)<span class="font-normal text-davi-silver">· {{ $result->period_label }}</span>@endif</p>
                        <div class="mt-auto flex flex-wrap gap-1.5">
                            <span class="adm-badge {{ $result->status->badgeClasses() }}">{{ $result->status->label() }}</span>
                            @if ($result->isOnSite())
                                <span class="adm-badge bg-emerald-500/15 text-emerald-300">No site</span>
                            @endif
                            @unless ($result->isAuthorized())
                                <span class="adm-badge {{ $result->authorization->badgeClasses() }}">{{ $result->authorization->label() }}</span>
                            @endunless
                        </div>
                    </div>
                </a>
            </li>
        @empty
            <li class="adm-card adm-muted sm:col-span-2 lg:col-span-3 2xl:col-span-4 min-[1800px]:col-span-5">Nenhum antes/depois {{ $active ? 'nesta situação' : 'cadastrado ainda' }}.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $results->links('admin.partials.pagination') }}</div>
@endsection
