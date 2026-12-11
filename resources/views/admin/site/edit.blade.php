@extends('layouts.admin')

@section('title', 'Conteúdo do site')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Conteúdo do site</h1>
            <p class="adm-muted mt-1">O que a landing puxa do painel. O visual e os textos da página continuam os do layout.</p>
        </div>
        <a href="{{ route('landing') }}" target="_blank" class="adm-btn-ghost">Ver o site ↗</a>
    </div>

    <form method="POST" action="{{ route('admin.site.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
            <section class="adm-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="adm-subtitle">WhatsApp dos botões</h2>
                    <span @class(['adm-badge', 'bg-emerald-500/15 text-emerald-300' => $whatsapp, 'bg-amber-500/15 text-amber-300' => ! $whatsapp])>{{ $whatsapp ? 'OK' : 'Falta' }}</span>
                </div>
                <p class="text-sm">{{ $whatsapp ? \App\Domain\Leads\Support\Phone::format(\App\Domain\Leads\Support\Phone::normalize($whatsapp)) : 'Sem número: os botões "Chamar no WhatsApp" do site e do chat não funcionam.' }}</p>
                <a href="{{ route('admin.settings.edit') }}" class="mt-auto text-sm text-davi-red hover:underline">Alterar em Configurações →</a>
            </section>

            <section class="adm-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="adm-subtitle">Antes/depois</h2>
                    <span class="adm-badge bg-white/5 text-davi-silver">{{ $approvedResults }} aprovado(s)</span>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="show_results" value="0">
                    <input type="checkbox" name="show_results" value="1" @checked($showResults) class="h-4 w-4 accent-davi-red">
                    Mostrar na seção "Resultados" (antes das fotos fixas)
                </label>
                <a href="{{ route('admin.results.index', ['status' => 'approved']) }}" class="mt-auto text-sm text-davi-red hover:underline">Gerenciar em Resultados →</a>
            </section>

            <section class="adm-card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="adm-subtitle">Depoimentos</h2>
                    <span class="adm-badge bg-white/5 text-davi-silver">{{ $publishableReviews }} pronto(s)</span>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="show_reviews" value="0">
                    <input type="checkbox" name="show_reviews" value="1" @checked($showReviews) class="h-4 w-4 accent-davi-red">
                    Mostrar na seção "Depoimentos" (no lugar dos exemplos)
                </label>
                <a href="{{ route('admin.reviews.index', ['status' => 'approved']) }}" class="mt-auto text-sm text-davi-red hover:underline">Gerenciar em Avaliações →</a>
            </section>
        </div>

        <div><button type="submit" class="adm-btn">Salvar</button></div>
    </form>
@endsection
