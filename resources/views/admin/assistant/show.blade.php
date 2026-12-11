@extends('layouts.admin')

@section('title', 'Assistente de vendas')

@section('content')
    <h1 class="adm-title">Assistente de vendas</h1>
    <p class="adm-muted mt-1 mb-6">Escolha a situação, cole o que a pessoa respondeu e receba 3 sugestões de mensagem. Revise antes de enviar: a IA pode errar.</p>

    @unless ($available)
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            A IA está sem chave do Gemini. Coloque a <code>GEMINI_API_KEY</code> no <code>.env</code> do servidor para usar o assistente.
        </div>
    @endunless

    @php
        $studentModes = collect($modes)->filter->isForStudent()->map->value->values()->all();
        $suggestions = session('suggestions', []);
    @endphp

    <div class="grid gap-4 xl:grid-cols-2">
        {{-- Pedido --}}
        <form method="POST" action="{{ route('admin.assistant.suggest') }}" class="adm-card flex flex-col gap-4"
              x-data="{ mode: @js(old('mode', $modes[0]->value)), studentModes: @js($studentModes), sending: false }"
              @submit="sending = true">
            @csrf

            <fieldset>
                <legend class="adm-label">Situação</legend>
                <div class="grid gap-2 sm:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($modes as $index => $mode)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2.5 text-sm transition"
                               :class="mode === '{{ $mode->value }}' ? 'border-davi-red bg-davi-red/10 text-white' : 'border-white/10 text-davi-silver hover:border-white/30'">
                            <input type="radio" name="mode" value="{{ $mode->value }}" x-model="mode" class="sr-only">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs font-bold">{{ $index + 1 }}</span>
                            {{ $mode->label() }}
                        </label>
                    @endforeach
                </div>
                @error('mode') <p class="adm-error">{{ $message }}</p> @enderror
            </fieldset>

            {{-- Para quem: lead nas situações de venda, aluno nas de relacionamento (opcional: dá contexto à IA e o link do WhatsApp) --}}
            <div x-show="! studentModes.includes(mode)">
                <label for="f-lead" class="adm-label">Lead (opcional)</label>
                <select id="f-lead" name="lead_id" class="adm-input" :disabled="studentModes.includes(mode)">
                    <option value="">— sem lead —</option>
                    @foreach ($leads as $lead)
                        <option value="{{ $lead->id }}" @selected((string) old('lead_id') === (string) $lead->id)>{{ $lead->name }}</option>
                    @endforeach
                </select>
                <p class="adm-hint">A IA recebe só o primeiro nome, a etapa do funil e a objeção anotada. Nunca o telefone.</p>
            </div>
            <div x-show="studentModes.includes(mode)" x-cloak>
                <label for="f-student" class="adm-label">Aluno (opcional)</label>
                <select id="f-student" name="student_id" class="adm-input" :disabled="! studentModes.includes(mode)">
                    <option value="">— sem aluno —</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((string) old('student_id') === (string) $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
                <p class="adm-hint">A IA recebe só o primeiro nome, o plano e as parcelas em atraso. Nunca o telefone.</p>
            </div>

            <div>
                <label for="f-conversation" class="adm-label">Conversa</label>
                <textarea id="f-conversation" name="conversation" rows="7" maxlength="3000" required class="adm-input"
                          placeholder="Cole aqui a última mensagem da pessoa (ou o trecho da conversa).">{{ old('conversation') }}</textarea>
                @error('conversation') <p class="adm-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="f-note" class="adm-label">Observação para a IA (opcional)</label>
                <input id="f-note" name="note" type="text" maxlength="500" value="{{ old('note') }}" class="adm-input"
                       placeholder='Ex.: "posso parcelar em 3x" ou "ela já tentou outra consultoria"'>
                @error('note') <p class="adm-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="adm-btn self-start" :disabled="sending" :class="sending && 'opacity-60'">
                <span x-text="sending ? 'Pensando…' : 'Gerar sugestões'"></span>
            </button>
        </form>

        {{-- Sugestões --}}
        <section class="adm-card flex flex-col gap-3">
            <h2 class="adm-subtitle">Sugestões</h2>

            @if (session('assistantError'))
                <p class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ session('assistantError') }}</p>
            @elseif ($suggestions === [])
                <p class="adm-muted">As sugestões aparecem aqui. Nada da conversa fica guardado no sistema.</p>
            @endif

            @foreach ($suggestions as $index => $suggestion)
                <article class="flex flex-col gap-3 rounded-xl border border-white/10 bg-white/[0.03] p-4" x-data="{ copied: false }">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-davi-silver">Opção {{ $index + 1 }}</span>
                        @if ($suggestion['alerts'])
                            <span class="adm-badge bg-amber-500/15 text-amber-300" title="{{ implode(', ', $suggestion['alerts']) }}">Palavra de alerta: {{ implode(', ', $suggestion['alerts']) }}</span>
                        @endif
                    </div>
                    <p class="whitespace-pre-line text-sm text-white" x-ref="text">{{ $suggestion['text'] }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="adm-btn-ghost !h-9 !px-4"
                                @click="navigator.clipboard.writeText($refs.text.innerText); copied = true; setTimeout(() => copied = false, 1500)"
                                x-text="copied ? 'Copiado!' : 'Copiar'">Copiar</button>
                        @if ($suggestion['whatsapp'])
                            <a href="{{ $suggestion['whatsapp'] }}" target="_blank" rel="noopener" class="adm-btn !h-9 !px-4">Abrir no WhatsApp</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    </div>

    {{-- Prompts (só o dono) --}}
    @can('manage-settings')
        <details class="adm-card mt-4" @if ($errors->has('prompts.*')) open @endif>
            <summary class="cursor-pointer select-none font-semibold text-white">Ajustar os prompts da IA</summary>
            <p class="adm-muted mt-2">As instruções gerais valem para todas as situações; cada situação tem o seu objetivo. As regras de compliance (sem prometer resultado, sem prescrição, palavras proibidas) são fixas e sempre entram.</p>

            <form method="POST" action="{{ route('admin.assistant.prompts.update') }}" class="mt-4 grid gap-4 lg:grid-cols-2">
                @csrf
                @method('PUT')
                <div class="lg:col-span-2">
                    <label for="f-prompt-base" class="adm-label">Instruções gerais</label>
                    <textarea id="f-prompt-base" name="prompts[base]" rows="6" maxlength="{{ \App\Http\Requests\Admin\Assistant\UpdateAssistantPromptsRequest::MAX_LENGTH }}" required class="adm-input">{{ old('prompts.base', $prompts['base']) }}</textarea>
                    @error('prompts.base') <p class="adm-error">{{ $message }}</p> @enderror
                </div>
                @foreach ($modes as $index => $mode)
                    <div>
                        <label for="f-prompt-{{ $mode->value }}" class="adm-label">{{ $index + 1 }}. {{ $mode->label() }}</label>
                        <textarea id="f-prompt-{{ $mode->value }}" name="prompts[{{ $mode->value }}]" rows="5" maxlength="{{ \App\Http\Requests\Admin\Assistant\UpdateAssistantPromptsRequest::MAX_LENGTH }}" required class="adm-input">{{ old("prompts.{$mode->value}", $prompts[$mode->value]) }}</textarea>
                        @error("prompts.{$mode->value}") <p class="adm-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div class="lg:col-span-2"><button type="submit" class="adm-btn">Salvar prompts</button></div>
            </form>
        </details>
    @endcan
@endsection
