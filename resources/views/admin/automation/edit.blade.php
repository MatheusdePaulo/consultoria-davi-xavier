@extends('layouts.admin')

@section('title', 'Automação')

@section('content')
    <h1 class="adm-title">Automação</h1>
    <p class="adm-muted mt-1 mb-6">Metas, semanas do mês e importação da planilha antiga.</p>

    <div class="flex flex-col gap-4">
        {{-- Metas --}}
        <section class="adm-card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="adm-subtitle">Metas de {{ $month->translatedFormat('F \d\e Y') }}</h2>
                    <p class="adm-muted mt-1">Deixe em branco o que não tem meta. A visão geral avisa quando o mês estiver abaixo do ritmo.</p>
                </div>
                <x-admin.month-picker :month="$month" route="admin.automation.edit" />
            </div>
            <form method="POST" action="{{ route('admin.automation.goals.update') }}" class="mt-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($metrics as $metric)
                        @php $current = $goals[$metric->value] ?? null; @endphp
                        <x-admin.field :name="'goals['.$metric->value.']'" :label="$metric->label().($metric->isMoney() ? ' (R$)' : '')"
                                       :type="$metric->isMoney() ? 'text' : 'number'" min="0" :inputmode="$metric->isMoney() ? 'decimal' : 'numeric'"
                                       :value="$current === null ? '' : ($metric->isMoney() ? number_format($current / 100, 2, ',', '.') : $current)" />
                    @endforeach
                </div>
                <button type="submit" class="adm-btn mt-4">Salvar metas</button>
            </form>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            {{-- Semanas --}}
            <section class="adm-card">
                <h2 class="adm-subtitle">Semanas do mês</h2>
                <p class="adm-muted mt-1">
                    Define como o mês é dividido em semanas na Visão geral e no relatório em PDF (Sem. 1, Sem. 2…).
                    Serve para comparar uma semana com a outra do mesmo jeito que era feito na planilha.
                </p>
                <p class="mt-3 text-sm">Configuração atual: <code class="text-white">{{ $settings['metrics.week_ranges'] }}</code></p>
                <p class="mt-2 text-sm text-davi-silver">Em {{ $month->translatedFormat('F') }} isso fica assim:</p>
                <ul class="mt-1 grid grid-cols-2 gap-x-4 gap-y-1 text-sm sm:grid-cols-3">
                    @foreach ($weeks as $index => $week)
                        <li><span class="font-semibold text-white">Sem. {{ $index + 1 }}</span> · dias {{ $week['start']->day }} a {{ $week['end']->day }}</li>
                    @endforeach
                </ul>
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer font-semibold text-white">Como mudar</summary>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-davi-silver">
                        <li>Cada semana é "dia inicial-dia final", separadas por vírgula. Ex.: <code class="text-white">5-11</code> = do dia 5 ao dia 11.</li>
                        <li>A primeira começa no dia <code class="text-white">1</code>, uma emenda na outra (sem pular nem repetir dia) e a última termina em <code class="text-white">fim</code> (último dia do mês, seja 28, 30 ou 31).</li>
                        <li>Semanas de domingo a sábado, por exemplo, mudam a cada mês; por isso o padrão usa dias fixos, como na planilha.</li>
                    </ul>
                </details>
                <a href="{{ route('admin.settings.edit') }}#f-metrics-week_ranges" class="mt-3 inline-block text-sm text-davi-red hover:underline">Alterar nas configurações</a>
            </section>

            {{-- Importador --}}
            <section class="adm-card">
                <h2 class="adm-subtitle">Importar planilha antiga</h2>
                <p class="adm-muted mt-1">Envie o .xlsx de acompanhamento mensal. Você confere tudo antes de gravar.</p>
                <form method="POST" action="{{ route('admin.automation.import.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3">
                    @csrf
                    <div>
                        <label for="f-file" class="adm-label">Planilha (.xlsx, até 8 MB)</label>
                        <input id="f-file" type="file" name="file" accept=".xlsx" required class="block w-full text-sm text-davi-text file:mr-3 file:rounded-full file:border-0 file:bg-white/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-white/20">
                        @error('file') <p class="adm-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <x-admin.field name="year" label="Ano (opcional)" type="number" min="2020" max="2100" placeholder="Automático" />
                        <x-admin.field name="month" label="Mês 1–12 (opcional)" type="number" min="1" max="12" placeholder="Nome da aba" />
                    </div>
                    <div><button type="submit" class="adm-btn">Pré-visualizar</button></div>
                </form>
            </section>
        </div>
    </div>
@endsection
