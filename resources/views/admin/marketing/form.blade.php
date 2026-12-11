@extends('layouts.admin')

@section('title', $post->exists ? 'Editar post' : 'Novo post')

@section('content')
    <a href="{{ route('admin.marketing.index', ['mes' => $post->scheduled_on?->format('Y-m')]) }}" class="text-sm text-davi-silver hover:text-white">← Marketing</a>
    <h1 class="adm-title mt-2 mb-6">{{ $post->exists ? 'Editar post' : 'Novo post' }}</h1>

    @if ($alerts)
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            Palavra(s) de alerta: <strong>{{ implode(', ', $alerts) }}</strong>. Revise antes de publicar.
        </div>
    @endif

    <form method="POST" action="{{ $post->exists ? route('admin.marketing.update', $post) : route('admin.marketing.store') }}" class="flex flex-col gap-4">
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 xl:grid-cols-[1fr_1.2fr]">
            <section class="adm-card grid content-start gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-admin.field name="title" label="Tema" :value="$post->title" required placeholder="Ex.: 3 erros no café da manhã" /></div>
                <x-admin.field name="scheduled_on" label="Data" type="date" :value="$post->scheduled_on?->format('Y-m-d')" class="[color-scheme:dark]" required />
                <div>
                    <label for="f-channel" class="adm-label">Canal</label>
                    <select id="f-channel" name="channel" class="adm-input">
                        @foreach ($channels as $channel)
                            <option value="{{ $channel->value }}" @selected(old('channel', $post->channel?->value) === $channel->value)>{{ $channel->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-status" class="adm-label">Situação</label>
                    <select id="f-status" name="status" class="adm-input">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $post->status?->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-admin.field name="link" label="Link (depois de publicado)" type="url" :value="$post->link" placeholder="https://instagram.com/p/…" />
            </section>

            <section class="adm-card">
                <label for="f-caption" class="adm-label">Legenda / roteiro</label>
                <textarea id="f-caption" name="caption" rows="9" maxlength="2200" class="adm-input">{{ old('caption', $post->caption) }}</textarea>
                <p class="adm-hint">Ao salvar, o texto é conferido com as palavras de alerta das Configurações.</p>
                @error('caption') <p class="adm-error">{{ $message }}</p> @enderror
            </section>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="adm-btn">{{ $post->exists ? 'Salvar' : 'Adicionar ao calendário' }}</button>
            <a href="{{ route('admin.marketing.index', ['mes' => $post->scheduled_on?->format('Y-m')]) }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>

    @if ($post->exists)
        <form method="POST" action="{{ route('admin.marketing.destroy', $post) }}" class="mt-6" onsubmit="return confirm('Remover este post do calendário?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm text-red-300 underline hover:text-red-200">Remover do calendário</button>
        </form>
    @endif
@endsection
