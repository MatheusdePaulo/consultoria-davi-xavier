@extends('layouts.admin')

@section('title', 'Chatbot')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Chatbot</h1>
            <p class="adm-muted mt-1">O Mini Xavier, no <a href="{{ route('chatbot') }}" target="_blank" class="text-davi-red hover:underline">/chat</a> e no botão de dúvidas da landing.</p>
        </div>
        <a href="{{ route('admin.leads.index', ['source' => 'chatbot']) }}" class="adm-btn-ghost">{{ $leadsThisMonth }} lead(s) do chat este mês →</a>
    </div>

    <div class="grid gap-4 xl:grid-cols-[1fr_400px]">
        <form method="POST" action="{{ route('admin.chatbot.update') }}" class="adm-card flex flex-col gap-4">
            @csrf
            @method('PUT')
            <label class="flex items-center gap-3 text-sm">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled)) class="h-5 w-5 accent-davi-red">
                <span><strong class="text-white">IA ligada</strong> — desligada, o chat responde só com o roteiro fixo de dúvidas.</span>
            </label>
            <div>
                <label for="f-knowledge" class="adm-label">O que a IA sabe sobre a consultoria</label>
                <textarea id="f-knowledge" name="knowledge" rows="12" maxlength="4000" required class="adm-input">{{ old('knowledge', $knowledge) }}</textarea>
                <p class="adm-hint">Um fato por linha. A IA não inventa além disso: o que não estiver aqui, ela manda perguntar ao Davi no WhatsApp.</p>
                @error('knowledge') <p class="adm-error">{{ $message }}</p> @enderror
            </div>
            <div><button type="submit" class="adm-btn">Salvar</button></div>
        </form>

        <aside class="flex flex-col gap-4">
            <section @class(['adm-card', 'adm-card-accent' => ! $hasKey])>
                <h2 class="adm-subtitle">Situação</h2>
                <dl class="mt-3 grid gap-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-davi-silver">Chave do Gemini</dt>
                        <dd @class(['font-semibold', 'text-emerald-300' => $hasKey, 'text-amber-300' => ! $hasKey])>{{ $hasKey ? 'Configurada' : 'Falta configurar' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-davi-silver">Modelo</dt><dd class="text-white">{{ $model }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-davi-silver">No site agora</dt>
                        <dd class="text-white">{{ $enabled && $hasKey ? 'IA + roteiro' : 'Só roteiro fixo' }}</dd></div>
                </dl>
                @unless ($hasKey)
                    <p class="adm-hint mt-3">Coloque <code class="text-white">GEMINI_API_KEY</code> no arquivo <code class="text-white">.env</code> do servidor. A chave nunca vai para o navegador.</p>
                @endunless
            </section>

            <section class="adm-card">
                <h2 class="adm-subtitle">Testar</h2>
                <form method="POST" action="{{ route('admin.chatbot.test') }}" class="mt-3 flex flex-col gap-2">
                    @csrf
                    <label for="f-question" class="sr-only">Pergunta de teste</label>
                    <input id="f-question" name="question" maxlength="300" required value="{{ old('question') }}" placeholder="Ex.: tem aplicativo?" class="adm-input">
                    <button type="submit" class="adm-btn-ghost">Perguntar</button>
                </form>
                @if (session('testReply'))
                    <p class="mt-3 whitespace-pre-line rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white">{{ session('testReply') }}</p>
                @endif
            </section>

            <details class="adm-card group">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                    <span class="adm-subtitle">Regras fixas da IA</span>
                    <span class="text-davi-silver transition group-open:rotate-180" aria-hidden="true">▾</span>
                </summary>
                <ul class="mt-3 flex list-disc flex-col gap-1.5 pl-5 text-sm">
                    <li>Diz que é uma IA; respostas curtas, em português.</li>
                    <li>Não passa preço, não promete resultado.</li>
                    <li>Não monta dieta nem rotina de exercícios; saúde → Davi e médico.</li>
                    <li>Não pede dados pessoais nem guarda a conversa.</li>
                    <li>Resposta com palavra de alerta (Configurações) é descartada e o chat usa o roteiro fixo.</li>
                </ul>
            </details>
        </aside>
    </div>
@endsection
