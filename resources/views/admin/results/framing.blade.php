@extends('layouts.admin')

@section('title', 'Enquadramento — '.$result->display_name)

@section('content')
    <a href="{{ route('admin.results.show', $result) }}" class="text-sm text-davi-silver hover:text-white">← {{ $result->display_name }}</a>
    <h1 class="adm-title mt-2">Enquadramento</h1>
    <p class="adm-muted mt-1 mb-5">O sistema iguala o zoom e a altura do corpo nas fotos. Só recorta, aproxima e desloca: a pessoa nunca é alterada.</p>

    @error('composition')
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $message }}</div>
    @enderror
    @error('cells')
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $message }}</div>
    @enderror

    <div data-framing class="grid gap-4 xl:grid-cols-[1fr_360px]">
        <script type="application/json" data-framing-config>@json($framing)</script>

        <section class="adm-card !p-3 sm:!p-4">
            <canvas data-preview class="block aspect-[1095/795] w-full cursor-grab touch-none rounded-lg bg-black active:cursor-grabbing" aria-label="Prévia da montagem padronizada"></canvas>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 px-1">
                <p data-status class="text-sm text-davi-silver" role="status">Abrindo as fotos…</p>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" data-guides checked class="h-4 w-4 accent-davi-red">
                    Linhas-guia
                </label>
            </div>
            <ul data-notes hidden class="mt-3 list-disc space-y-1 rounded-xl border border-amber-500/30 bg-amber-500/10 py-3 pl-8 pr-4 text-sm text-amber-200"></ul>
        </section>

        <aside class="flex flex-col gap-4">
            <section class="adm-card">
                <h2 class="adm-subtitle">Ajuste manual</h2>
                <p class="adm-hint !mt-1">Clique numa foto da prévia para escolher. Arraste para mover; role o mouse para o zoom.</p>
                <p class="mt-3 text-sm">Foto: <strong data-selected-label class="text-white">Antes</strong></p>

                <label for="f-zoom" class="adm-label mt-4">Zoom</label>
                <div class="flex items-center gap-2">
                    <button type="button" data-zoom-step="out" class="adm-btn-ghost !h-9 !w-9 !px-0" aria-label="Afastar">−</button>
                    <input id="f-zoom" type="range" min="0" max="1000" value="0" data-zoom class="h-2 flex-1 accent-davi-red">
                    <button type="button" data-zoom-step="in" class="adm-btn-ghost !h-9 !w-9 !px-0" aria-label="Aproximar">+</button>
                </div>

                <p class="adm-label mt-4">Posição</p>
                <div class="grid w-36 grid-cols-3 gap-1.5">
                    <span></span>
                    <button type="button" data-move="up" class="adm-btn-ghost !h-10 !px-0" aria-label="Mover para cima">↑</button>
                    <span></span>
                    <button type="button" data-move="left" class="adm-btn-ghost !h-10 !px-0" aria-label="Mover para a esquerda">←</button>
                    <button type="button" data-move="down" class="adm-btn-ghost !h-10 !px-0" aria-label="Mover para baixo">↓</button>
                    <button type="button" data-move="right" class="adm-btn-ghost !h-10 !px-0" aria-label="Mover para a direita">→</button>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" data-reset-cell class="adm-btn-ghost !h-10">Restaurar esta foto</button>
                    <button type="button" data-swap-side class="adm-btn-ghost !h-10">Trocar antes ⇄ depois</button>
                    @if ($result->hasSecondRow())
                        <button type="button" data-swap-rows class="adm-btn-ghost !h-10">Trocar as linhas ⇅</button>
                    @endif
                </div>
            </section>

            <form method="POST" action="{{ route('admin.results.framing.update', $result) }}" class="adm-card flex flex-col gap-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="composition" data-composition>
                <p class="adm-muted">A imagem final sai com <strong class="text-white">1095×795</strong>, do jeito da prévia (sem as linhas e a moldura vermelha). As fotos originais continuam guardadas.</p>
                <button type="submit" class="adm-btn w-full">Salvar enquadramento</button>
                <button type="button" data-reset-all class="adm-btn-ghost w-full">Restaurar tudo (automático)</button>
            </form>
        </aside>
    </div>

    @vite('resources/js/admin/result-framing.js')
@endsection
