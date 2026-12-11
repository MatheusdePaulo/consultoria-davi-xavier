@extends('layouts.admin')

@section('title', 'Avaliações')

@php use App\Domain\Marketing\Enums\ReviewStatus; @endphp

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Avaliações</h1>
            <p class="adm-muted mt-1">Depoimentos dos alunos. Vão para o site só os <strong class="text-white">aprovados com autorização</strong>.</p>
        </div>
        <a href="{{ route('admin.reviews.create') }}" class="adm-btn">+ Nova avaliação</a>
    </div>

    {{-- Resumo em uma linha --}}
    <div class="mb-4 grid grid-cols-3 gap-3">
        <div class="adm-card !p-4">
            <p class="text-xs text-davi-silver">Nota média</p>
            <p class="mt-1 font-title text-xl text-white sm:text-2xl">{{ $average ? number_format($average, 1, ',', '') : '—' }} <span class="text-base text-amber-300">★</span></p>
        </div>
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="adm-card !p-4 hover:border-white/25">
            <p class="text-xs text-davi-silver">Para revisar</p>
            <p @class(['mt-1 font-title text-xl sm:text-2xl', 'text-amber-300' => $pendingCount > 0, 'text-white' => $pendingCount === 0])>{{ $pendingCount }}</p>
        </a>
        <div class="adm-card !p-4">
            <p class="text-xs text-davi-silver">Prontas para o site</p>
            <p class="mt-1 font-title text-xl text-white sm:text-2xl">{{ $publishableCount }}</p>
        </div>
    </div>

    <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Filtrar por situação">
        @php $active = $filters['status'] ?? null; @endphp
        <a href="{{ route('admin.reviews.index') }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $active === null, 'border border-white/15 hover:border-white/40' => $active !== null])>Todas</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.reviews.index', ['status' => $status->value]) }}" @class(['rounded-full px-4 py-2 font-semibold transition', 'bg-davi-red text-white' => $active === $status->value, 'border border-white/15 hover:border-white/40' => $active !== $status->value])>{{ $status->label() }}</a>
        @endforeach
    </nav>

    @error('status')
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $message }}</div>
    @enderror

    <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($reviews as $review)
            <li class="adm-card flex flex-col gap-3 !p-4" x-data="{ more: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-white">{{ $review->author_name }}</p>
                        <p class="text-xs text-davi-silver">{{ $review->received_on->format('d/m/Y') }} · {{ $review->source->label() }}</p>
                    </div>
                    <span class="shrink-0 text-amber-300" aria-label="Nota {{ $review->rating }} de 5">{{ str_repeat('★', $review->rating) }}<span class="text-white/15">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                </div>

                <p class="whitespace-pre-line text-sm" :class="more ? '' : 'line-clamp-4'">{{ $review->body }}</p>
                @if (mb_strlen($review->body) > 220)
                    <button type="button" @click="more = !more" class="-mt-2 self-start text-xs text-davi-silver underline" x-text="more ? 'ver menos' : 'ver mais'"></button>
                @endif

                <div class="mt-auto flex flex-wrap items-center gap-1.5">
                    @php $photoCount = count($review->photoPaths()); $messageCount = count($review->messages ?? []); @endphp
                    @if ($messageCount > 1)
                        <span class="adm-badge bg-white/5 text-davi-silver">{{ $messageCount }} mensagens{{ $photoCount ? ' · '.$photoCount.' foto'.($photoCount > 1 ? 's' : '') : '' }}</span>
                    @endif
                    <span class="adm-badge {{ $review->status->badgeClasses() }}">{{ $review->status->label() }}</span>
                    @unless ($review->isAuthorized())
                        <span class="adm-badge bg-white/5 text-davi-silver">Sem autorização</span>
                    @endunless
                    @if ($alerts[$review->id] ?? [])
                        <span class="adm-badge bg-amber-500/15 text-amber-300" title="{{ implode(', ', $alerts[$review->id]) }}">Palavra de alerta</span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-white/5 pt-3">
                    <form method="POST" action="{{ route('admin.reviews.status.update', $review) }}" class="flex flex-wrap gap-2">
                        @csrf
                        @method('PUT')
                        @if ($review->status !== ReviewStatus::Approved)
                            @can('approve', $review)
                                <button type="submit" name="status" value="approved" @disabled(! $review->isAuthorized()) title="{{ $review->isAuthorized() ? '' : 'Precisa da autorização do aluno' }}"
                                        class="adm-btn !h-9 !px-4 disabled:cursor-not-allowed disabled:opacity-35">Aprovar</button>
                            @endcan
                        @endif
                        @if ($review->status !== ReviewStatus::Hidden)
                            <button type="submit" name="status" value="hidden" class="adm-btn-ghost !h-9 !px-4">Ocultar</button>
                        @else
                            <button type="submit" name="status" value="pending" class="adm-btn-ghost !h-9 !px-4">Voltar para revisão</button>
                        @endif
                    </form>
                    <a href="{{ route('admin.reviews.edit', $review) }}" class="ml-auto text-sm text-davi-silver hover:text-white">Editar</a>
                </div>
            </li>
        @empty
            <li class="adm-card adm-muted md:col-span-2 2xl:col-span-3">Nenhuma avaliação {{ $active ? 'nesta situação' : 'ainda' }}. Peça pelo WhatsApp na ficha do aluno.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $reviews->links('admin.partials.pagination') }}</div>
    <p class="mt-4 text-[11px] text-davi-silver">No site, sempre com o aviso: "{{ $disclaimer }}"</p>
@endsection
