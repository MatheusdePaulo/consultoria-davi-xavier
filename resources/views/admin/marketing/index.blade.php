@extends('layouts.admin')

@section('title', 'Marketing')

@php
    $firstDay = $month->startOfMonth();
    $lastDay = $month->endOfMonth();
    $gridStart = $firstDay->startOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $gridEnd = $lastDay->endOfWeek(\Carbon\CarbonInterface::SATURDAY);
    $statusDot = ['idea' => 'bg-white/40', 'producing' => 'bg-amber-400', 'scheduled' => 'bg-sky-400', 'published' => 'bg-emerald-400'];
    $maxLeads = max(1, $leadsBySource->max('value'));
@endphp

@section('content')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="adm-title">Marketing</h1>
            <p class="adm-muted mt-1">Calendário de conteúdo de {{ $month->translatedFormat('F \d\e Y') }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.month-picker :month="$month" route="admin.marketing.index" />
            <a href="{{ route('admin.marketing.create') }}" class="adm-btn !h-10">+ Novo post</a>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[1fr_320px]">
        {{-- Calendário (desktop) --}}
        <section class="adm-card hidden !p-3 lg:block">
            <div class="grid grid-cols-7 gap-px overflow-hidden rounded-xl bg-white/10 text-sm">
                @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $weekday)
                    <div class="bg-[#0b0b0b] px-2 py-2 text-center text-xs font-semibold uppercase tracking-wider text-davi-silver">{{ $weekday }}</div>
                @endforeach
                @for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay())
                    @php $inMonth = $day->isSameMonth($month); $posts = $postsByDay->get($day->toDateString(), collect()); @endphp
                    <div @class(['group relative min-h-[110px] bg-[#0b0b0b] p-1.5 2xl:min-h-[130px]', 'opacity-40' => ! $inMonth])>
                        <div class="mb-1 flex items-center justify-between px-1">
                            <span @class(['text-xs', 'rounded-full bg-davi-red px-1.5 font-bold text-white' => $day->isToday(), 'text-davi-silver' => ! $day->isToday()])>{{ $day->day }}</span>
                            @if ($inMonth)
                                <a href="{{ route('admin.marketing.create', ['data' => $day->toDateString()]) }}" class="text-xs text-davi-silver opacity-0 transition hover:text-white focus:opacity-100 group-hover:opacity-100" aria-label="Novo post em {{ $day->format('d/m') }}">+</a>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1">
                            @foreach ($posts as $post)
                                <a href="{{ route('admin.marketing.edit', $post) }}" title="{{ $post->title }} · {{ $post->channel->label() }} · {{ $post->status->label() }}"
                                   class="flex items-center gap-1.5 truncate rounded-md bg-white/5 px-1.5 py-1 text-xs text-white hover:bg-white/10">
                                    <span class="h-2 w-2 shrink-0 rounded-full {{ $statusDot[$post->status->value] }}"></span>
                                    <span class="truncate">{{ $post->title }}</span>
                                    @if ($alerts[$post->id] ?? false) <span class="ml-auto text-amber-300" aria-label="Palavra de alerta">!</span> @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endfor
            </div>
        </section>

        {{-- Lista (celular / tablet) --}}
        <section class="flex flex-col gap-2 lg:hidden">
            @forelse ($postsByDay as $date => $posts)
                <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-davi-silver">{{ \Carbon\Carbon::parse($date)->translatedFormat('D, d/m') }}</p>
                @foreach ($posts as $post)
                    <a href="{{ route('admin.marketing.edit', $post) }}" class="adm-card flex items-center gap-3 !p-3">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $statusDot[$post->status->value] }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold text-white">{{ $post->title }}</span>
                            <span class="block text-xs text-davi-silver">{{ $post->channel->label() }} · {{ $post->status->label() }}</span>
                        </span>
                        @if ($alerts[$post->id] ?? false) <span class="adm-badge bg-amber-500/15 text-amber-300">alerta</span> @endif
                    </a>
                @endforeach
            @empty
                <p class="adm-card adm-muted">Nenhum post neste mês.</p>
            @endforelse
        </section>

        <aside class="flex flex-col gap-4">
            <section class="adm-card">
                <h2 class="adm-subtitle">No mês</h2>
                <ul class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    @foreach (\App\Domain\Marketing\Enums\PostStatus::cases() as $status)
                        <li class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full {{ $statusDot[$status->value] }}"></span>
                            {{ $status->label() }} <span class="ml-auto font-semibold text-white">{{ $statusCounts[$status->value] }}</span>
                        </li>
                    @endforeach
                </ul>
                @if (collect($alerts)->filter()->isNotEmpty())
                    <p class="mt-4 rounded-lg bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                        <strong>!</strong> = post com palavra de alerta (compliance). Revise antes de publicar.
                    </p>
                @endif
            </section>

            <section class="adm-card">
                <h2 class="adm-subtitle">Leads do mês por origem</h2>
                <ol class="mt-3 flex flex-col gap-2.5">
                    @foreach ($leadsBySource as $source)
                        <li>
                            <div class="mb-1 flex justify-between text-sm"><span>{{ $source['label'] }}</span><span class="font-semibold text-white">{{ $source['value'] }}</span></div>
                            <div class="h-2 rounded-full bg-white/5"><div class="h-full rounded-full bg-gradient-to-r from-davi-red-dark to-davi-red" style="width: {{ $source['value'] > 0 ? max(3, round($source['value'] / $maxLeads * 100)) : 0 }}%"></div></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
