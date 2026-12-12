@extends('layouts.app')

@php
    $modo = ($modo ?? 'classificacao') === 'duvidas' ? 'duvidas' : 'classificacao';
    // ?embed=1 → aberto DENTRO do painel flutuante da landing (iframe): sem fundo, sem moldura, X fecha o painel
    $embed = $modo === 'duvidas' && request()->boolean('embed');
    // ?de=site → aberto por um botão da landing: o topo mostra um X que volta para o site (e não a seta para a tela de entrada)
    $fromSite = ! $embed && $modo === 'classificacao' && request()->query('de') === 'site';
@endphp
@section('title', $modo === 'duvidas' ? 'Tire suas dúvidas com a IA do Davi | TEAM DXavier' : 'Converse com a IA do Davi | TEAM DXavier')
@section('meta_description', $modo === 'duvidas'
    ? 'Tire suas dúvidas sobre o acompanhamento da TEAM DXavier com o Mini Xavier, a IA do Davi.'
    : 'Converse com o Mini Xavier, a IA do Davi: tire suas dúvidas e conte um pouco sobre seus objetivos.')
{{-- O chat não entra no Google (conversa, não conteúdo); os links dele podem ser seguidos. --}}
@section('robots', 'noindex, follow')

{{-- =====================================================================
     CHAT COM A IA (Mini Xavier)
       • O roteiro (consentimento, triagem, dúvidas dos botões) roda no navegador.
       • Pergunta ESCRITA: primeiro procura nas respostas fixas abaixo (FAQ), que não gastam crédito.
         Só o que fica FORA do roteiro vai para /chat/mensagem (Gemini, chave só no servidor).
         Sem IA ou com erro, cai na mensagem padrão de chamar o Davi no WhatsApp. As mensagens não são guardadas.
       • Triagem (com consentimento): o WhatsApp é pedido logo depois do nome e já cria o lead no painel (/chat/lead),
         mesmo que a pessoa desista no meio. No fim, as respostas vão para o link assinado que /chat/lead devolveu.
       • DOIS MODOS ($modo, definido na rota — routes/web.php):
           classificacao (/chat, vem da tela de entrada):
             consentimento (LGPD) → nome → WhatsApp (cria o lead) → objetivo → atendimento → rotina → resumo + WhatsApp,
             depois responde dúvidas frequentes por palavras-chave.
           duvidas (/chat/duvidas, vem da landing page):
             só tira dúvidas (mesmas respostas por palavras-chave). Não pede nem guarda dados.
       • Sugestões (chips) de dúvida que já foram respondidas não aparecem de novo.
       • Responsivo: mobile = tela cheia · tablet = janela 720px · desktop = janela 860px.

       $whatsappBase vem de Painel → Configurações → WhatsApp.
       EMBED (/chat/duvidas?embed=1): versão que abre no painel do canto da landing (chat-flutuante.blade.php);
         o X avisa a página de fora (postMessage 'mx-close') para fechar o painel.
       DO SITE (/chat?de=site): links da landing para o chat; no lugar da seta "voltar" aparece um X que volta para a landing.
       O botão "voltar" leva para url('/') — se a tela de entrada tiver outra rota, troque.

       Regras do conteúdo (não inventar promessa): sem preço, sem prometer resultado,
       a IA não passa dieta nem exercício e avisa que é uma IA.
     ===================================================================== --}}

@section('content')
    @php
        $whatsappDigits = \App\Domain\Leads\Support\Phone::digits((string) app(\App\Domain\Core\Services\Settings::class)->get('company.whatsapp'));
        $whatsappBase   = $whatsappDigits !== '' ? 'https://wa.me/'.$whatsappDigits : '#';
        $privacidadeUrl = route('privacy');
        $aiOn           = app(\App\Domain\Chatbot\Services\MiniXavier::class)->isAvailable();
    @endphp
    @if ($embed)
    <main class="relative h-[100dvh] bg-[#070707] overflow-hidden">
        <div class="relative w-full h-full">
            <div class="relative flex flex-col h-full overflow-hidden bg-[#070707]">
    @else
    <main class="relative flex items-stretch justify-center min-h-[100dvh] bg-davi-black overflow-hidden md:items-center md:p-6">

        {{-- Ambiente (igual à tela de entrada) --}}
        <div aria-hidden="true"
             class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-[1000px] pointer-events-none hidden lg:block
                bg-[linear-gradient(90deg,rgba(255,255,255,0)_0%,rgba(255,255,255,0.043)_35%,rgba(255,255,255,0.043)_65%,rgba(255,255,255,0)_100%)]"></div>
        <img src="{{ asset('images/logo-grande-desktop.png') }}" alt="" aria-hidden="true"
             class="absolute left-0 top-0 h-[1080px] w-auto max-w-none pointer-events-none hidden lg:block">
        <img src="{{ asset('images/bloom-desktop.png') }}" alt="" aria-hidden="true"
             class="absolute right-[-150px] top-1/2 -translate-y-1/2 h-[1080px] w-auto max-w-none brightness-150 pointer-events-none hidden lg:block">

        {{-- ===== JANELA DO CHAT ===== --}}
        <div class="relative z-10 w-full h-[100dvh] md:max-w-[720px] lg:max-w-[860px] md:h-[min(900px,calc(100dvh-48px))]">
            <span aria-hidden="true" class="mx-light hidden md:block"></span>

            <div class="relative flex flex-col h-full overflow-hidden bg-[#070707] md:border-[3px] md:border-davi-red-dark md:rounded-[20px]">
    @endif

                {{-- Cabeçalho --}}
                <header class="relative z-10 flex items-center gap-3 shrink-0 h-[68px] md:h-20 px-3 md:px-5
                           bg-gradient-to-r from-davi-red-dark/70 via-[#0c0c0c] to-[#0c0c0c] border-b border-white/10">
                    @if ($embed)
                    <button type="button" id="mx-close" aria-label="Fechar o chat"
                            class="order-last ml-auto flex items-center justify-center w-10 h-10 rounded-full text-white/80 hover:bg-white/10 hover:text-white transition-colors">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                    @elseif ($fromSite)
                    <a href="{{ route('landing') }}" aria-label="Fechar o chat e voltar para o site"
                       class="order-last ml-auto flex items-center justify-center w-10 h-10 rounded-full text-white/80 hover:bg-white/10 hover:text-white transition-colors">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </a>
                    @else
                    <a href="{{ $modo === 'duvidas' ? route('landing') : url('/') }}" aria-label="{{ $modo === 'duvidas' ? 'Voltar para o site' : 'Voltar para o início' }}"
                       class="flex items-center justify-center w-10 h-10 rounded-full text-white/80 hover:bg-white/10 hover:text-white transition-colors">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5 8 12l7 7"/></svg>
                    </a>
                    @endif

                    <div class="relative w-11 h-11 md:w-12 md:h-12 shrink-0">
                    <span class="block w-full h-full overflow-hidden rounded-full bg-davi-red/25 ring-2 ring-davi-red">
                        <img src="{{ asset('images/mini-xavier.webp') }}" alt="Mini Xavier"
                             class="w-full h-full object-cover object-top scale-[1.7] origin-top">
                    </span>
                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-400 border-2 border-[#0c0c0c]"></span>
                    </div>

                    <div class="min-w-0">
                        <p class="font-poppins font-bold text-white text-base md:text-lg leading-tight">Mini Xavier</p>
                        <p class="font-body text-xs text-davi-silver truncate">IA do Davi · online agora</p>
                    </div>

                    @if ($modo === 'classificacao' && ! $fromSite)
                    <a href="{{ route('landing') }}"
                       class="btn-outline hidden sm:inline-flex ml-auto !h-10 !px-5 !py-0 !border !text-sm">
                        Ver o site
                    </a>
                    @endif
                </header>

                {{-- Mensagens --}}
                <div id="mx-log" role="log" aria-live="polite" aria-label="Conversa com o Mini Xavier"
                     class="mx-scroll relative flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 md:px-6 py-5 flex flex-col gap-3
                        bg-[radial-gradient(ellipse_at_top,rgba(125,3,0,0.22),transparent_60%)]"></div>

                {{-- Respostas rápidas --}}
                {{-- No painel da landing (embed) as sugestões são menores e ocupam no máximo ~3 linhas,
                     para não encolher a conversa enquanto a pessoa ainda está lendo --}}
                <div id="mx-chips" role="group" aria-label="Respostas rápidas"
                     class="mx-scroll shrink-0 flex gap-2 px-4 md:px-6 pb-3 empty:hidden
                            flex-wrap overflow-y-auto {{ $embed ? 'gap-1.5 max-h-[112px]' : 'max-h-[34%]' }}"></div>

                {{-- Campo de texto --}}
                <form id="mx-form" autocomplete="off" class="shrink-0 flex items-center gap-2 px-3 md:px-5 pt-3 pb-2 border-t border-white/10 bg-[#0a0a0a]">
                    <label for="mx-input" class="sr-only">Escreva sua mensagem</label>
                    <input id="mx-input" type="text" maxlength="300" placeholder="Escreva sua mensagem…"
                           class="flex-1 min-w-0 h-12 px-5 rounded-full bg-white/5 border border-white/10 text-white placeholder-white/40
                              font-body text-base outline-none focus:border-davi-red focus:bg-white/[0.07] transition-colors">
                    <button type="submit" aria-label="Enviar"
                            class="shrink-0 flex items-center justify-center w-12 h-12 rounded-full bg-davi-red text-white
                               transition-all duration-300 hover:scale-110 hover:shadow-[0_0_22px_3px_rgba(225,6,0,0.6)] active:scale-95">
                        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="shrink-0 px-4 pb-3 pt-1 text-center font-body text-[11px] leading-snug text-davi-silver/60 bg-[#0a0a0a]">
                    O Mini Xavier é uma inteligência artificial e pode errar. Ele não substitui o Davi nem orientação médica.
                </p>
            </div>
        </div>

        <script>
            (function () {
                var closeBtn = document.getElementById('mx-close');           // só existe no modo embed
                if (closeBtn) closeBtn.addEventListener('click', function () {
                    if (window.parent !== window) window.parent.postMessage('mx-close', window.location.origin);
                });
                var BASE = '{{ $whatsappBase }}';
                var PRIV = '{{ $privacidadeUrl }}';
                var AVATAR = '{{ asset('images/mini-xavier.webp') }}';
                var EMBED = {{ $embed ? 'true' : 'false' }};          // painel da landing: sugestões menores
                var MODO = '{{ $modo }}';                       // 'classificacao' | 'duvidas'
                var AI_ON = {{ $aiOn ? 'true' : 'false' }};     // IA (Gemini) ligada no painel e com chave
                var MSG_URL = @js(route('chatbot.message'));
                var LEAD_URL = @js(route('chatbot.lead'));
                var CSRF = @js(csrf_token());
                var history = [];                                // últimas perguntas/respostas livres (contexto da IA)

                var log = document.getElementById('mx-log');
                var chipsEl = document.getElementById('mx-chips');
                var form = document.getElementById('mx-form');
                var input = document.getElementById('mx-input');
                var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                var data = {}, step = 'consent', busy = false, lastWho = null, run = 0, current = null;
                var asked = [];                                  // regras de FAQ já respondidas (não sugerir de novo)

                /* ---------- utilidades ---------- */
                function sleep(ms) { return new Promise(function (r) { setTimeout(r, reduce ? Math.min(ms, 40) : ms); }); }
                function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
                function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
                function toBottom() { log.scrollTo({ top: log.scrollHeight, behavior: reduce ? 'auto' : 'smooth' }); }
                function fill(t) { return t.replace('{nome}', data.nome || ''); }
                function post(url, body) {
                    return fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify(body)
                    }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, body: j }; }); });
                }

                /* ---------- balões ---------- */
                function botAvatar(show) {
                    if (!show) return el('span', 'w-7 shrink-0');
                    var w = el('span', 'w-7 h-7 shrink-0 overflow-hidden rounded-full bg-davi-red/25 ring-1 ring-davi-red');
                    var i = el('img', 'w-full h-full object-cover object-top scale-[1.7] origin-top'); i.src = AVATAR; i.alt = '';
                    w.appendChild(i); return w;
                }
                function row(who) {
                    var r = el('div', 'mx-in flex items-end gap-2 ' + (who === 'user' ? 'justify-end' : 'justify-start'));
                    if (who === 'bot') r.appendChild(botAvatar(lastWho !== 'bot'));
                    lastWho = who; log.appendChild(r); return r;
                }
                function bubble(who, text) {
                    var r = row(who);
                    r.appendChild(el('div', 'max-w-[82%] md:max-w-[72%] px-4 py-2.5 font-body text-[15px] leading-relaxed whitespace-pre-line ' +
                        (who === 'user'
                            ? 'bg-davi-red text-white rounded-2xl rounded-br-md'
                            : 'bg-[#15191d] text-davi-text border border-white/10 rounded-2xl rounded-bl-md'), text));
                    toBottom(); return r;
                }
                function typing() {
                    var r = row('bot');
                    var b = el('div', 'flex items-center gap-1.5 px-4 py-3.5 bg-[#15191d] border border-white/10 rounded-2xl rounded-bl-md');
                    for (var i = 0; i < 3; i++) b.appendChild(el('span', 'mx-dot'));
                    r.appendChild(b); toBottom();
                    return function () { r.remove(); };
                }
                async function say(msgs, token) {
                    for (var i = 0; i < msgs.length; i++) {
                        var t = typing();
                        await sleep(Math.min(1500, 450 + msgs[i].length * 13));
                        t();
                        if (token !== run) return false;
                        bubble('bot', fill(msgs[i]));
                        await sleep(160);
                    }
                    return true;
                }

                /* ---------- WhatsApp ---------- */
                function waUrl() {
                    if (BASE === '#' || !BASE) return '#';
                    var m = 'Olá, Davi! Conversei com o Mini Xavier.';
                    if (data.nome) m += ' Meu nome é ' + data.nome + '.';
                    if (data.objetivo) m += ' Meu objetivo: ' + data.objetivo.toLowerCase() + '.';
                    if (data.modalidade) m += ' Atendimento: ' + data.modalidade.toLowerCase() + '.';
                    if (data.rotina) m += ' Hoje: ' + data.rotina.toLowerCase() + '.';
                    return BASE + '?text=' + encodeURIComponent(m);
                }

                /* ---------- respostas rápidas (chips) ---------- */
                function setChips(list) {
                    chipsEl.innerHTML = '';
                    (list || []).forEach(function (c) {
                        var base = 'mx-chip inline-flex items-center justify-center rounded-full font-body font-semibold text-left transition-all duration-200 ' +
                            (EMBED ? 'min-h-[32px] px-3 py-1 text-xs ' : 'min-h-[40px] px-4 py-2 text-sm ');   // painel: sugestões menores
                        var e;
                        if (c.wa || c.href) {
                            e = el('a', base + (c.wa ? 'bg-davi-red border border-davi-red text-white hover:brightness-110' : 'border border-white/20 text-white/80 hover:border-white/50'), c.label);
                            e.href = c.wa ? waUrl() : c.href; e.target = '_blank'; e.rel = 'noopener';
                        } else {
                            e = el('button', base + 'border border-davi-red text-white hover:bg-davi-red hover:-translate-y-0.5', c.label);
                            e.type = 'button';
                            e.addEventListener('click', function () { choose(c); });
                        }
                        chipsEl.appendChild(e);
                    });
                    toBottom();
                }

                var OBJ = [
                    { label: 'Emagrecer', keys: ['emagre', 'perder', 'peso', 'gordura', 'secar'] },
                    { label: 'Ganhar massa muscular', keys: ['massa', 'hipertrof', 'ganhar', 'musculo', 'definir'] },
                    { label: 'Saúde e disposição', keys: ['saude', 'disposicao', 'qualidade', 'energia'] },
                    { label: 'Preparação para esporte', keys: ['esporte', 'competi', 'prepar', 'atleta', 'luta'] },
                    { label: 'Ainda não sei', keys: ['nao sei', 'indecis', 'duvida'] }
                ];
                var MOD = [
                    { label: 'Online', keys: ['online', 'distancia', 'remot'] },
                    { label: 'Presencial', keys: ['presencial', 'pessoalmente', 'academia'] },
                    { label: 'Ainda não sei', keys: ['nao sei', 'indecis', 'tanto faz'] }
                ];
                var ROT = [
                    { label: 'Estou parado(a) hoje', keys: ['parado', 'sedentar', 'nada', 'zero', 'nao faco'] },
                    { label: '1 a 2 vezes por semana', keys: ['1', '2', 'uma', 'duas', 'pouco'] },
                    { label: '3 a 4 vezes por semana', keys: ['3', '4', 'tres', 'quatro'] },
                    { label: '5 vezes ou mais', keys: ['5', '6', '7', 'cinco', 'todo dia', 'diario', 'mais'] }
                ];
                function faqChips() {
                    return [
                        { label: 'Entrar em contato com o Davi', wa: true },   // CTA (vermelho) → WhatsApp; sempre o 1º
                        { label: 'Como funciona?', faq: 'como funciona' },
                        { label: 'Tem aplicativo?', faq: 'aplicativo' },
                        { label: 'Quanto tempo dura?', faq: 'quanto tempo dura' },
                        { label: 'Corrige exercícios?', faq: 'corrige exercicio video' },
                        { label: 'Atende online?', faq: 'online presencial' }
                    ].filter(function (c) {                        // tira as dúvidas já respondidas
                        return !c.faq || asked.indexOf(faqFind(c.faq)) < 0;
                    });
                }

                /* ---------- dúvidas frequentes (palavras-chave) ---------- */
                var FAQ = [
                    [/(preco|valor|quanto custa|custa|mensalidade|pagamento|pagar|parcel|desconto)/,
                        ['Os valores o Davi passa direto com você, depois de entender o seu momento e o seu objetivo.']],
                    [/(garant|promet|resultado|milagre)/,
                        ['O Davi não promete resultado: cada pessoa responde de um jeito. O que ele garante é acompanhamento próximo e orientação individual ao longo do caminho.']],
                    [/(lesao|machuc|dor |dores|doenca|remedio|medic|saude|pressao|diabet|cirurg|gravid|cardiac)/,
                        ['Se você tem lesão ou condição de saúde, conte direto para o Davi no WhatsApp. E vale conversar com o seu médico antes de começar qualquer atividade física.']],
                    [/(corrig|video|tecnica|execucao|postura)/,
                        ['Sim! Você pode mandar vídeos dos exercícios direto pelo WhatsApp e o Davi faz a correção.']],
                    [/(dieta|cardapio|o que comer|plano alimentar|ficha|planilha|treino|me passa|passa pra mim)/,
                        ['Por aqui eu não passo dieta nem treino: isso é individual e o Davi vê com você depois de entender o seu momento.', 'Se você tem alguma preferência ou restrição na alimentação, conte para ele no WhatsApp: ele explica como funciona no acompanhamento.']],
                    [/(aplicativo|\bapp\b|refeic|foto da comida)/,
                        ['O acompanhamento acontece pelo aplicativo: lá você acompanha a sua evolução e pode enviar as suas refeições. O contato direto com o Davi é pelo WhatsApp.']],
                    [/(quanto tempo|duracao|dura\b|duram|meses|12|prazo|contrato)/,
                        ['O acompanhamento principal tem duração de 12 meses. É o tempo para construir uma evolução contínua, com o Davi ajustando o caminho junto com você.']],
                    [/(online|presencial|a distancia|onde|cidade|local)/,
                        ['O Davi atende online e também presencialmente. Na conversa com ele vocês veem qual formato combina mais com a sua rotina.']],
                    [/(como funciona|funciona|consultoria|acompanhamento|como e)/,
                        ['Primeiro você conversa com o Davi, para ele entender o seu momento e o seu objetivo. Depois o acompanhamento é individual, com orientação contínua pelo aplicativo e pelo WhatsApp.']],
                    [/(whatsapp|zap|falar com|humano|contato|telefone|atendente|davi)/,
                        ['Claro! É só tocar no botão abaixo para chamar o Davi no WhatsApp.'], true],
                    [/^(oi|ola|opa|bom dia|boa tarde|boa noite|e ai)\b/,
                        ['Oi! Posso tirar dúvidas sobre a consultoria ou te ajudar a falar com o Davi.']]
                ];
                function faqFind(text) {
                    var t = norm(text) + ' ';
                    for (var i = 0; i < FAQ.length; i++) if (FAQ[i][0].test(t)) return FAQ[i];
                    return null;
                }

                /* ---------- cartão de resumo ---------- */
                function summary() {
                    var r = row('bot');
                    var c = el('div', 'w-full max-w-[88%] md:max-w-[75%] overflow-hidden rounded-2xl border border-davi-red-dark bg-[#0d0d0d]');
                    c.appendChild(el('p', 'px-4 py-3 font-poppins font-bold text-sm tracking-[0.08em] uppercase text-white bg-gradient-to-r from-davi-red-dark/80 to-transparent', 'Resumo para o Davi'));
                    var dl = el('dl', 'px-4 py-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 font-body text-sm');
                    [['Nome', data.nome], ['Objetivo', data.objetivo], ['Atendimento', data.modalidade], ['Rotina', data.rotina], ['WhatsApp', data.whatsapp]].forEach(function (p) {
                        dl.appendChild(el('dt', 'text-davi-silver', p[0])); dl.appendChild(el('dd', 'text-white', p[1] || '—'));
                    });
                    c.appendChild(dl);
                    var box = el('div', 'px-4 pb-4 flex flex-col items-stretch gap-2');
                    var a = el('a', 'btn-primary !h-12 !py-0 !px-4 text-base w-full', 'Chamar o Davi no WhatsApp →');
                    a.href = waUrl(); a.target = '_blank'; a.rel = 'noopener';
                    var again = el('button', 'self-center text-xs text-davi-silver underline underline-offset-2 hover:text-white py-1', 'Recomeçar conversa');
                    again.type = 'button'; again.addEventListener('click', restart);
                    box.appendChild(a); box.appendChild(again); c.appendChild(box);
                    r.appendChild(c); toBottom();
                }

                /* ---------- fluxo ---------- */
                function ask(question, chips, nextStep) {
                    current = { question: question, chips: chips, step: nextStep };
                    step = nextStep;
                    setChips(chips);
                }

                async function advance(value, label) {
                    var tk = run; busy = true; setChips([]);
                    if (step === 'consent') {
                        if (value === 'sim') {
                            data.consent = true;
                            if (!await say(['Combinado, uso só para o atendimento.', 'Como posso te chamar?'], tk)) return;
                            step = 'nome'; current = { question: 'Como posso te chamar?', chips: [], step: 'nome' };
                        } else {
                            if (!await say(['Tudo bem! Não vou guardar nada.', 'Posso responder dúvidas gerais sobre a consultoria, ou você chama o Davi direto no WhatsApp.'], tk)) return;
                            step = 'livre'; current = null; setChips(faqChips());
                        }
                    } else if (step === 'nome') {
                        data.nome = label;
                        if (!await say(['Prazer, {nome}!', 'Qual é o seu WhatsApp com DDD? Assim o Davi consegue falar com você.'], tk)) return;
                        ask('Qual é o seu WhatsApp com DDD?', [], 'whatsapp');
                    } else if (step === 'objetivo') {
                        data.objetivo = label;
                        if (!await say(['Anotado! Sem pressa: o objetivo pode ser ajustado depois, junto com o Davi.', 'Você prefere acompanhamento online ou presencial?'], tk)) return;
                        ask('Você prefere acompanhamento online ou presencial?', MOD, 'modalidade');
                    } else if (step === 'modalidade') {
                        data.modalidade = label;
                        if (!await say(['Certo. E como está a sua rotina de atividade física hoje?'], tk)) return;
                        ask('Como está a sua rotina de atividade física hoje?', ROT, 'rotina');
                    } else if (step === 'whatsapp') {
                        if (value === 'pular') {             // só por texto ("prefiro não"): não há botão de pular
                            if (!await say(['Tudo bem! Sem o número o Davi não consegue te chamar, mas no fim te mostro o botão para você chamar ele.'], tk)) return;
                        } else {
                            var res = null;
                            try {
                                res = await post(LEAD_URL, { consent: true, name: data.nome, phone: label });
                            } catch (e) { res = null; }
                            if (token_changed(tk)) return;
                            if (res && res.status === 422) {
                                var msg = (res.body && res.body.errors && res.body.errors.phone) ? res.body.errors.phone[0] : 'Não consegui registrar esse número.';
                                if (!await say([msg], tk)) return;
                                ask('Qual é o seu WhatsApp com DDD?', [], 'whatsapp');
                                busy = false; input.focus(); return;
                            }
                            data.whatsapp = label;
                            if (res && res.ok && res.body) { data.answersUrl = res.body.answers_url; }
                            if (!await say([res && res.ok ? 'Anotado! O Davi vai te chamar em breve.' : 'Não consegui avisar o Davi agora, mas no fim te mostro o botão para você chamar ele.'], tk)) return;
                        }
                        if (!await say(['Agora me conta: qual é o seu principal objetivo?'], tk)) return;
                        ask('Qual é o seu principal objetivo agora?', OBJ, 'objetivo');
                    } else if (step === 'rotina') {
                        data.rotina = label;
                        if (data.answersUrl) {
                            try { await post(data.answersUrl, { goal: data.objetivo, format: data.modalidade, routine: data.rotina }); } catch (e) { /* o lead já existe; só ficam sem as respostas */ }
                            if (token_changed(tk)) return;
                        }
                        if (!await say(['Perfeito, {nome}! Já tenho o suficiente para o Davi te entender.',
                            'Se você tem alguma lesão ou condição de saúde, conte direto para ele. E vale conversar com o seu médico antes de começar.',
                            'Esse é o resumo da nossa conversa:'], tk)) return;
                        summary();
                        await sleep(500);
                        if (!await say(['O acompanhamento principal do Davi é o de 12 meses. No WhatsApp ele explica como funciona e tira todas as suas dúvidas.'], tk)) return;
                        step = 'livre'; current = null; setChips(faqChips());
                    }
                    busy = false; if (step === 'nome' || step === 'whatsapp') input.focus();
                }
                function token_changed(tk) { return tk !== run; }

                async function answerFaq(text, rule, viaChip) {
                    var tk = run; busy = true; setChips([]);
                    var aiReply = null;
                    // Texto digitado vai para a IA (entende o contexto: "sou vegano", "tenho 50 anos"...). O roteiro responde
                    // os botões de dúvida e fica de reserva quando a IA está desligada ou falha.
                    if (AI_ON && !viaChip) {
                        var t = typing();
                        try {
                            var res = await post(MSG_URL, { message: text, history: history.slice(-8) });
                            aiReply = res.ok && res.body && res.body.reply ? res.body.reply : null;
                        } catch (e) { aiReply = null; }
                        t();
                        if (tk !== run) return;
                    }
                    var ok;
                    if (aiReply) {
                        history.push({ role: 'user', text: text }, { role: 'model', text: aiReply });
                        bubble('bot', aiReply);
                        ok = true;
                    } else {
                        if (rule && asked.indexOf(rule) < 0) asked.push(rule);
                        ok = await say(rule ? rule[1] : ['Não tenho essa resposta com segurança por aqui. O Davi responde isso melhor: quer chamar ele no WhatsApp?'], tk);
                    }
                    if (!ok) return;
                    if (current) {                                   // estava no meio do fluxo: retoma a pergunta
                        if (!await say(['Voltando: ' + current.question.charAt(0).toLowerCase() + current.question.slice(1)], tk)) return;
                        setChips(current.chips);
                    } else {
                        var list = faqChips();
                        if (!rule || rule[2]) list = list.filter(function (c) { return !c.faq; });
                        setChips(list);
                    }
                    busy = false;
                }

                function choose(c) {
                    if (busy) return;
                    bubble('user', c.label);
                    if (c.faq) { answerFaq(c.faq, faqFind(c.faq), true); return; }
                    if (step === 'consent' || step === 'whatsapp') { advance(c.value, c.label); return; }
                    advance(null, c.label);
                }

                function onText(text) {
                    if (busy) return;
                    bubble('user', text);
                    var rule;
                    if (step === 'consent') {
                        var n = norm(text);
                        if (/^(sim|pode|claro|ok|beleza|aceito|bora|vamos|s)\b/.test(n)) { advance('sim'); return; }
                        if (/^(nao|n\b|agora nao)/.test(n)) { advance('nao'); return; }
                        rule = faqFind(text);
                        answerFaq(text, rule);
                        return;
                    }
                    if (step === 'whatsapp') {
                        if ((text.match(/\d/g) || []).length >= 10 && text.indexOf('?') < 0) { advance(null, text.trim()); return; }
                        if (/^(nao|n\b|prefiro|pular)/.test(norm(text))) { advance('pular', text); return; }
                        answerFaq(text, faqFind(text)); return;
                    }
                    if (step === 'nome') {
                        if (text.length <= 30 && text.indexOf('?') < 0) {
                            var nome = text.trim().replace(/\s+/g, ' ');
                            advance(null, nome.charAt(0).toUpperCase() + nome.slice(1));
                            return;
                        }
                        answerFaq(text, faqFind(text)); return;
                    }
                    var opts = step === 'objetivo' ? OBJ : step === 'modalidade' ? MOD : step === 'rotina' ? ROT : null;
                    if (opts) {
                        var t = norm(text);
                        for (var i = 0; i < opts.length; i++) {
                            for (var k = 0; k < opts[i].keys.length; k++) {
                                if (t.indexOf(opts[i].keys[k]) >= 0) { advance(null, opts[i].label); return; }
                            }
                        }
                    }
                    answerFaq(text, faqFind(text));
                }

                async function start() {
                    var tk = run; busy = true; setChips([]);
                    if (MODO === 'duvidas') {                    // landing page: só tira dúvidas, sem coletar dados
                        if (!await say(['Oi! Eu sou o Mini Xavier, a IA do Davi.',
                            'Pode perguntar o que quiser sobre a consultoria: como funciona, aplicativo, duração, atendimento online ou presencial…',
                            'Escolha uma das dúvidas abaixo ou escreva a sua.'], tk)) return;
                        step = 'livre'; current = null; setChips(faqChips());
                        busy = false; return;
                    }
                    if (!await say(['Oi! Eu sou o Mini Xavier, a IA do Davi.',
                        'Sou uma inteligência artificial: ajudo a tirar dúvidas e a entender o seu momento, mas quem acompanha você de verdade é o Davi.',
                        'Posso guardar as suas respostas apenas para o atendimento? Isso leva cerca de 2 minutos.'], tk)) return;
                    step = 'consent'; current = null;
                    setChips([
                        { label: 'Sim, pode', value: 'sim' },
                        { label: 'Não agora', value: 'nao' },
                        { label: 'Ler a política de privacidade', href: PRIV }
                    ]);
                    busy = false;
                }
                function restart() {
                    run++; data = {}; step = 'consent'; lastWho = null; current = null; asked = []; history = [];
                    log.innerHTML = ''; setChips([]); start();
                }

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var v = input.value.trim(); if (!v) return;
                    input.value = ''; onText(v);
                });
                start();
            })();
        </script>
    </main>
@endsection
