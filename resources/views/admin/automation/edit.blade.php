@extends('layouts.admin')

@section('title', 'Automação')

@section('content')
    <h1 class="adm-title">Automação</h1>
    <p class="adm-muted mt-1 mb-6">Metas, mensagens-modelo, semanas do mês e importação da planilha antiga.</p>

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

        {{-- Mensagens-modelo --}}
        <section class="adm-card">
            <h2 class="adm-subtitle">Mensagens-modelo (WhatsApp)</h2>
            <p class="adm-muted mt-1">Use <code class="text-white">{nome}</code> para o primeiro nome do lead ou aluno. Evite prometer resultado e a palavra "treino".</p>
            <form method="POST" action="{{ route('admin.automation.templates.update') }}" class="mt-4 grid gap-4 lg:grid-cols-2">
                @csrf
                @method('PUT')
                @foreach (['welcome_template' => 'Boas-vindas', 'fup_template_1' => 'FUP 1', 'fup_template_2' => 'FUP 2', 'fup_template_3' => 'FUP 3', 'renewal_template' => 'Renovação (aluno)', 'payment_reminder_template' => 'Lembrete de parcela (aluno)', 'pix_charge_template' => 'Cobrança no Pix (parcela)', 'review_request_template' => 'Pedido de avaliação (aluno)'] as $field => $label)
                    <div>
                        <label for="f-{{ $field }}" class="adm-label">{{ $label }}</label>
                        <textarea id="f-{{ $field }}" name="automation[{{ $field }}]" rows="3" maxlength="600" required class="adm-input">{{ old("automation.$field", $settings["automation.$field"]) }}</textarea>
                        @error("automation.$field") <p class="adm-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div class="lg:col-span-2"><button type="submit" class="adm-btn">Salvar mensagens</button></div>
            </form>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            {{-- Semanas --}}
            <section class="adm-card">
                <h2 class="adm-subtitle">Semanas do mês</h2>
                <p class="mt-2 text-sm">Hoje: <code class="text-white">{{ $settings['metrics.week_ranges'] }}</code></p>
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
