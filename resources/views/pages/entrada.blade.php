@extends('layouts.app')

@php $seo = app(\App\Domain\Site\Seo::class); @endphp
@section('title', 'TEAM DXavier | Davi Xavier Consultoria')
@section('meta_description', 'Conheça a TEAM DXavier e descubra um acompanhamento individual com foco em evolução física. Atendimento online e presencial em Pindoretama, Ceará.')
@section('robots', 'index, follow')
@section('canonical', $seo->url('entrada'))

@push('head')
    <script type="application/ld+json">{!! $seo->jsonLd('entrada', 'TEAM DXavier | Davi Xavier Consultoria', 'Conheça a TEAM DXavier e descubra um acompanhamento individual com foco em evolução física. Atendimento online e presencial em Pindoretama, Ceará.') !!}</script>
@endpush

@section('content')
    <main class="relative flex flex-col items-center min-h-[100dvh] bg-davi-black overflow-hidden lg:justify-center">
        {{-- Título da página para buscadores e leitores de tela (a tela é visual: logo + 2 cards). --}}
        <h1 class="sr-only">TEAM DXavier — Davi Xavier</h1>

        {{-- ===== FAIXA CINZA CENTRAL — luz suave atrás dos cards ===== --}}
        <div aria-hidden="true"
             class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-[440px] lg:w-[1000px] pointer-events-none hidden md:block
                bg-[linear-gradient(90deg,rgba(255,255,255,0)_0%,rgba(255,255,255,0.043)_35%,rgba(255,255,255,0.043)_65%,rgba(255,255,255,0)_100%)]"></div>

        {{-- ===== MARCA D'ÁGUA — logo grande na esquerda (tamanho original, cortado pela borda da tela) ===== --}}
        <img
            src="{{ asset('images/logo-grande-desktop.png') }}"
            alt=""
            aria-hidden="true"
            class="absolute left-0 top-0 h-[1080px] w-auto max-w-none pointer-events-none hidden md:block md:opacity-50 lg:opacity-100"
        >

        {{-- ===== BLOOM — brilho vermelho na direita ===== --}}
        <img
            src="{{ asset('images/bloom-desktop.png') }}"
            alt=""
            aria-hidden="true"
            class="absolute right-[-150px] top-1/2 -translate-y-1/2 h-[1080px] w-auto max-w-none brightness-150 pointer-events-none hidden md:block md:opacity-15 lg:opacity-100"
        >

        {{-- ==========================================================================
             MOBILE (abaixo de 768px) — tela única, SEM rolagem.
             O palco ocupa a altura toda do celular e o script no fim deste bloco
             ajusta o zoom para caber em qualquer tamanho de tela (desenho base: 392×850).
             Tablet (768 a 1023px) usa o bloco "TABLET" logo abaixo e o desktop (lg) usa o bloco "entry-stage", sem alterações.
             ATENÇÃO: os textos dos cards existem nos dois blocos. Se mudar o texto, mude nos dois.
             ========================================================================== --}}
        <div id="m-stage" class="md:hidden relative z-10 flex flex-col items-center w-full h-[100dvh] overflow-hidden">

            {{-- Marca d'água (só mobile) --}}
            <img
                src="{{ asset('images/logo-grande-desktop.png') }}"
                alt=""
                aria-hidden="true"
                class="absolute left-0 top-0 h-full w-auto max-w-none pointer-events-none"
            >

            {{-- Logo --}}
            <div class="relative z-20 shrink-0 mt-[22px]">
                <img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-[52px] w-auto">
            </div>

            {{-- Cards --}}
            <div data-m-cards class="relative z-10 flex-1 min-h-0 w-full max-w-[440px] px-[32px] flex flex-col justify-center gap-[61px]">

                {{-- Card 1 — Consultoria --}}
                <section class="m-card relative h-[269px]">
                    <span aria-hidden="true" class="card-light"></span>

                    {{-- Bloom: brilho vermelho fraco atrás da parte de cima da foto. z-index -1 = fica POR TRÁS do card,
                         então só aparece em volta da cabeça, onde ela vaza do card. --}}
                    <span aria-hidden="true" class="m-bloom absolute -z-10 left-1/2 -translate-x-1/2 -top-[100px] w-[240px] h-[180px]"></span>

                    {{-- Foto do Davi, maior e só da cintura para cima (a mesa fica fora do recorte); a cabeça vaza para cima do card e a base some no preto.
                         O PNG não é 100% opaco: a segunda cópia por baixo impede que a borda do card apareça através da foto. --}}
                    <div class="m-photo absolute left-1/2 -translate-x-1/2 -top-[62px] h-[172px] overflow-hidden pointer-events-none">
                        <img
                            src="{{ asset('images/davi-com-degrade.png') }}"
                            alt=""
                            aria-hidden="true"
                            class="absolute left-0 top-0 h-[300px] w-auto max-w-none"
                        >
                        <img
                            src="{{ asset('images/davi-com-degrade.png') }}"
                            alt="Davi Xavier, fundador da TEAM DXavier"
                            class="relative h-[300px] w-auto max-w-none"
                        >
                    </div>

                    {{-- Card inteiro clicável (só mobile): camada invisível por cima do card leva para o mesmo destino do botão.
                         Fica fora da navegação por teclado/leitor de tela, que continuam usando o botão. --}}
                    <a href="{{ route('landing') }}" aria-hidden="true" tabindex="-1"
                       class="absolute inset-0 z-[25] rounded-[22px] active:bg-white/[0.04] transition-colors"></a>

                    <h2 class="absolute left-[22px] top-[116px] font-poppins font-title text-white text-[20px] leading-[1.3]">
                        Conheça a consultoria
                    </h2>
                    <p data-m-fit class="absolute left-[22px] right-[22px] top-[154px] text-davi-text font-body text-[13px] leading-[17px]">
                        Conheça o acompanhamento individual, descubra como funciona e o que faz parte da sua jornada de evolução.
                    </p>
                    <a href="{{ route('landing') }}"
                       data-m-fit-limit
                       class="btn-outline group absolute z-30 right-[12px] bottom-[20px] !w-[135px] !h-[33px] !px-0 !py-0 !border !text-[12px]">
                        Ver o site
                        <span class="ml-2 transition-transform group-hover:translate-x-1">→</span>
                    </a>
                </section>

                {{-- Card 2 — Chatbot IA --}}
                {{-- Altura FIXA de 269px, igual ao card 1 (iOS e Android iguais): se a altura dependesse do texto, qualquer
                     linha a mais no aparelho esticava o card e o mascote (preso no fundo) deixava de vazar por cima. --}}
                <section class="m-card relative h-[269px]">
                    <span aria-hidden="true" class="card-light" style="animation-delay:-2s"></span>

                    {{-- Bloom atrás da cabeça do mascote (por trás do card, igual ao card 1) --}}
                    <span aria-hidden="true" class="m-bloom absolute -z-10 right-[-30px] -top-[85px] w-[220px] h-[170px]"></span>

                    {{-- Mascote: cabeça vaza para cima; a base é cortada na parte de dentro da borda (2px), como a foto do card 1 --}}
                    <div class="absolute right-[-24px] bottom-[-2px] h-[312px] z-20 pointer-events-none [clip-path:inset(-600px_-600px_2px_-600px)]">
                        <img
                            src="{{ asset('images/mini-xavier.webp') }}"
                            alt="Mini Xavier, o assistente virtual do Davi"
                            class="h-full w-auto max-w-none drop-shadow-2xl"
                        >
                    </div>

                    {{-- Card inteiro clicável (só mobile), igual ao card 1 --}}
                    <a href="{{ route('chatbot') }}" aria-hidden="true" tabindex="-1"
                       class="absolute inset-0 z-[25] rounded-[22px] active:bg-white/[0.04] transition-colors"></a>

                    {{-- Título, texto e botão posicionados como no card 1 (o texto não muda a altura do card).
                         Título e texto ficam acima do mascote, mas deixam o toque passar para o card. --}}
                    <h2 class="absolute z-30 pointer-events-none left-[22px] top-[22px] w-[185px] font-poppins font-title text-white text-[20px] leading-[26px]">
                        Converse com<br>a IA do Davi
                    </h2>
                    <p data-m-fit class="absolute z-30 pointer-events-none left-[22px] top-[88px] w-[156px] text-davi-text font-body text-[13px] leading-[17px]">
                        Tire suas dúvidas e conte um pouco sobre seus objetivos. Assim, o Davi conhece seu momento antes de conversar com você.
                    </p>
                    <div data-m-fit-limit class="absolute z-30 left-[20px] bottom-[15px] w-[150px]">
                        <a href="{{ route('chatbot') }}"
                           class="btn-primary group !w-[150px] !h-[34px] !px-0 !py-0 !text-[12px]">
                            Iniciar conversa
                            <span class="ml-1.5 transition-transform group-hover:translate-x-1">→</span>
                        </a>
                        <span class="pointer-events-none mt-[7px] flex items-center justify-center gap-1 text-davi-red text-[7px] leading-[10px] font-normal uppercase">
                            <span class="w-1 h-1 rounded-full bg-davi-red inline-block"></span>
                            Cerca de 2 min
                        </span>
                    </div>
                </section>
            </div>

            {{-- Rodapé --}}
            <footer class="relative z-10 shrink-0 w-full px-6 pt-2 pb-[14px] text-center">
                <p class="text-davi-silver/70 text-[10px] leading-[14px] max-w-[290px] mx-auto">
                    Suas respostas serão utilizadas conforme nossa
                    <a href="{{ route('privacy') }}" class="underline hover:text-white transition-colors">Política de Privacidade</a>.
                </p>
            </footer>
        </div>
        <script>
            // Mobile: encolhe/estica o palco para caber na altura e na largura de qualquer celular (sem rolagem).
            // O desenho base tem 850px de altura; se um card crescer (texto maior no aparelho), a base aumenta o que faltou.
            (function () {
                var s = document.getElementById('m-stage');
                if (!s) return;
                var cards = s.querySelector('[data-m-cards]');
                function apply(base, cw, h) {
                    var z = Math.min(h / base, cw / 360, 1.3);
                    s.style.zoom = z.toFixed(4);
                    s.style.width = (cw / z) + 'px';
                    s.style.height = (h / z) + 'px';
                    return z;
                }
                // Subtexto dos cards: se no aparelho ele quebrar em mais linhas e encostar no botão (ex.: Safari do iPhone),
                // diminui a fonte de 0,5 em 0,5px (até 11px) até sobrar 6px de folga. Em quem já cabe, nada muda.
                function fitTexts() {
                    var texts = s.querySelectorAll('[data-m-fit]');
                    for (var i = 0; i < texts.length; i++) {
                        var p = texts[i], limit = p.parentNode.querySelector('[data-m-fit-limit]');
                        if (!limit) continue;
                        p.style.fontSize = ''; p.style.lineHeight = '';
                        var size = 13;
                        while (size > 11 && p.offsetTop + p.offsetHeight > limit.offsetTop - 6) {
                            size -= 0.5;
                            p.style.fontSize = size + 'px';
                            p.style.lineHeight = (size * 17 / 13).toFixed(2) + 'px';
                        }
                    }
                }
                function fit() {
                    if (window.innerWidth >= 768) { s.style.zoom = ''; s.style.width = ''; s.style.height = ''; return; }
                    var cw = document.documentElement.clientWidth, h = window.innerHeight;
                    var z = apply(850, cw, h);
                    if (!cards || !s.offsetHeight) return;
                    fitTexts();
                    // k converte as medidas do navegador para os px do desenho (independe de como ele trata o zoom)
                    var k = s.offsetHeight / (h / z);
                    var kids = cards.children, needed = 0;
                    for (var i = 0; i < kids.length; i++) needed += kids[i].offsetHeight;
                    needed += (parseFloat(getComputedStyle(cards).rowGap) || 0) * k * (kids.length - 1);
                    var extra = (needed - cards.clientHeight) / k;
                    if (extra > 1) apply(850 + extra + 8, cw, h);
                }
                fit();
                // A fonte Poppins chega depois do primeiro desenho: mede de novo quando ela carregar.
                if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
                window.addEventListener('resize', fit);
                window.addEventListener('orientationchange', fit);
            })();
        </script>

        {{-- ==========================================================================
             TABLET (768px a 1023px) — o mesmo desenho do desktop (cards horizontais), em tamanho menor.
             Os cards (780×347, como no desktop) são reduzidos pelo script no fim deste bloco: ~84% no iPad
             em pé (768px) e até 100% perto de 920px; em tela baixa reduz mais, para caber sem rolagem.
             ATENÇÃO: os textos dos cards existem nos três blocos (mobile, tablet e desktop). Se mudar o texto, mude nos três.
             ========================================================================== --}}
        <div id="t-stage" class="hidden md:flex lg:hidden relative z-10 flex-col items-center flex-1 w-full">

            {{-- Logo --}}
            <div class="relative z-20 mt-5 mb-6">
                <img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-[82px] w-auto">
            </div>

            {{-- Cards (area central: fica no meio entre o logo e o rodapé) --}}
            <div class="relative z-10 flex flex-1 w-full items-center justify-center pt-[47px]">
                <div id="t-cards" class="relative flex flex-col gap-8 w-[780px] shrink-0">

                    {{-- ==================== CARD 1 — Consultoria ==================== --}}
                    <div class="relative w-[780px] h-[347px]">
                        <img src="{{ asset('images/card-desktop.png') }}" alt="" aria-hidden="true"
                             class="absolute inset-0 w-full h-full pointer-events-none">

                        <div class="t-card absolute left-[23px] top-[54px] w-[734px] h-[239px]">
                            <span aria-hidden="true" class="card-light"></span>

                            {{-- Foto do Davi: encostada na esquerda e embaixo; a cabeça vaza para cima do card (.entry-photo recorta a base por dentro da borda) --}}
                            <div class="entry-photo absolute left-[3px] bottom-0 h-[345px]">
                                <img src="{{ asset('images/davi-com-degrade.png') }}"
                                     alt="Davi Xavier, fundador da TEAM DXavier"
                                     class="h-full w-auto object-contain object-bottom">
                            </div>

                            {{-- Texto + botão --}}
                            <div class="absolute inset-y-0 left-[354px] right-[26px] flex flex-col pt-[27px] pb-[24px]">
                                <h2 class="font-poppins font-title text-white text-[28px] leading-[1.5] mb-[15px]">
                                    <span class="relative inline-block">
                                        <span aria-hidden="true" class="absolute -left-1 -right-6 inset-y-0 bg-gradient-to-r from-davi-red to-transparent"></span>
                                        <span class="relative">Conheça a consultoria</span>
                                    </span>
                                </h2>
                                <p class="text-davi-text font-body text-[14.5px] leading-[1.53]">
                                    Conheça o acompanhamento individual,<br>
                                    descubra como funciona e o que faz<br>
                                    parte da sua jornada de evolução.
                                </p>
                                <div class="mt-auto self-end">
                                    <a href="{{ route('landing') }}" class="btn-outline text-lg group w-[198px] h-[48px] px-0 py-0">
                                        Ver o site
                                        <span class="ml-2 transition-transform group-hover:translate-x-1">→</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ==================== CARD 2 — Chatbot IA ==================== --}}
                    <div class="relative w-[780px] h-[347px]">
                        <img src="{{ asset('images/card-desktop.png') }}" alt="" aria-hidden="true"
                             class="absolute inset-0 w-full h-full pointer-events-none">

                        <div class="t-card absolute left-[23px] top-[54px] w-[734px] h-[239px]">
                            <span aria-hidden="true" class="card-light" style="animation-delay:-2s"></span>

                            {{-- Fundo ambiente (direita, atrás do mascote) --}}
                            <img src="{{ asset('images/fundo-card2-degrade.png') }}" alt="" aria-hidden="true"
                                 class="absolute right-0 top-0 h-full w-auto rounded-r-[20px] pointer-events-none">

                            {{-- Texto + botão --}}
                            <div class="absolute z-10 inset-y-0 left-[33px] w-[440px] flex flex-col pt-[37px] pb-[26px]">
                                <h2 class="font-poppins font-title text-white text-[28px] leading-[1.5] mb-[6px]">
                                    <span class="relative inline-block ml-[5px]">
                                        <span aria-hidden="true" class="absolute -left-1 -right-6 inset-y-0 bg-gradient-to-r from-davi-red to-transparent"></span>
                                        <span class="relative">Converse com a IA do Davi</span>
                                    </span>
                                </h2>
                                <p class="text-davi-text font-body text-[14.5px] leading-[1.53]">
                                    Tire suas dúvidas e conte um pouco sobre seus<br>
                                    objetivos. Assim, o Davi conhece seu momento<br>
                                    antes de conversar com você.
                                </p>
                                <div class="flex items-center gap-3 mt-auto -ml-2">
                                    <a href="{{ route('chatbot') }}" class="btn-primary text-base group w-[188px] h-[45px] px-0 py-0">
                                        Iniciar conversa
                                        <span class="ml-2 transition-transform group-hover:translate-x-1">→</span>
                                    </a>
                                    <span class="flex items-center gap-1.5 text-davi-red text-[11.5px] font-normal uppercase">
                                        <span class="w-2 h-2 rounded-full bg-davi-red inline-block"></span>
                                        Cerca de 2 min
                                    </span>
                                </div>
                            </div>

                            {{-- Mascote: cabeça vaza para cima; a base é cortada na parte de dentro da borda, como a foto do card 1 --}}
                            <div class="absolute right-[22px] bottom-[-4px] z-20 h-[337px] flex items-end justify-end pointer-events-none [clip-path:inset(-600px_-600px_8px_-600px)]">
                                <img src="{{ asset('images/mini-xavier.webp') }}"
                                     alt="Mini Xavier, o assistente virtual do Davi"
                                     class="h-full w-auto object-contain drop-shadow-2xl">
                                {{-- Brilho vermelho atrás da cabeça --}}
                                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-28 h-28 rounded-full bg-davi-red/25 blur-3xl pointer-events-none"></div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Rodapé --}}
            <footer class="relative z-10 w-full px-6 pt-3 pb-[34px] text-center">
                <p class="text-white/85 text-[11px] leading-[16px] max-w-lg mx-auto">
                    Suas respostas serão utilizadas conforme nossa<br>
                    <a href="{{ route('privacy') }}" class="underline hover:text-white transition-colors">Política de Privacidade</a>.
                </p>
            </footer>
        </div>
        <script>
            // Tablet: reduz os cards (desenho do desktop, 780×347 cada) para a largura da tela e, em tela baixa, também para a altura.
            (function () {
                var cards = document.getElementById('t-cards');
                if (!cards) return;
                function fit() {
                    var w = window.innerWidth;
                    if (w < 768 || w >= 1024) { cards.style.zoom = ''; return; }
                    var vw = document.documentElement.clientWidth, vh = window.innerHeight;
                    var byWidth = 0.835 * vw / 768;                 // 768px => 83,5% do tamanho do desktop (como no desenho)
                    var byHeight = (vh - 280) / (347 * 2 + 32);     // 280 = logo + rodapé + folga; 726 = altura dos 2 cards + espaço
                    cards.style.zoom = Math.max(0.4, Math.min(1, byWidth, byHeight)).toFixed(4);
                }
                fit();
                window.addEventListener('resize', fit);
                window.addEventListener('orientationchange', fit);
            })();
        </script>

        {{-- ===== PALCO DESKTOP (lg em diante): tudo que precisa caber na tela. O CSS (.entry-stage) reduz o conjunto conforme a altura da janela ===== --}}
        <div class="entry-stage relative z-10 hidden lg:flex flex-col items-center flex-1 w-full">

            {{-- ===== LOGO TOPO ===== --}}
            <div class="relative z-20 mt-6 mb-6 lg:mt-4 lg:mb-0">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="TEAM DXavier"
                    class="h-10 md:h-12 lg:h-[82px] w-auto"
                >
            </div>

            {{-- ===== CONTAINER DOS CARDS ===== --}}
            <div class="relative z-10 flex flex-col gap-8 lg:gap-[7px] w-full max-w-[780px] px-4 lg:px-0 flex-1 justify-center
                lg:flex-none lg:justify-start lg:mt-[147px]">

                {{-- ==================== CARD 1 — Consultoria ==================== --}}
                {{-- Desktop: o PNG (780×347) tem o glow em volta. O card "de verdade" fica 23px da esquerda e 54px do topo, medindo 734×239. --}}
                <div class="relative lg:w-[780px] lg:h-[347px]">
                    <img
                        src="{{ asset('images/card-desktop.png') }}"
                        alt=""
                        aria-hidden="true"
                        class="absolute inset-0 w-full h-full pointer-events-none hidden lg:block"
                    >

                    <div class="entry-card-mobile relative flex flex-col
                        lg:absolute lg:left-[23px] lg:top-[54px] lg:w-[734px] lg:h-[239px] lg:block">

                        <span aria-hidden="true" class="card-light"></span>

                        {{-- Foto do Davi: encostada na esquerda e embaixo; a cabeça vaza para cima do card.
                             No desktop, a base e a lateral esquerda da foto ficam POR BAIXO da borda vermelha (.entry-photo no app.css) --}}
                        <div class="entry-photo relative w-full h-52 shrink-0
                            lg:absolute lg:left-0 lg:bottom-0 lg:w-auto lg:h-[345px]">
                            <img
                                src="{{ asset('images/davi-com-degrade.png') }}"
                                alt="Davi Xavier, fundador da TEAM DXavier"
                                class="w-full h-full object-contain object-bottom lg:w-auto"
                            >
                        </div>

                        {{-- Texto + botão --}}
                        <div class="flex flex-col px-6 py-5
                            lg:absolute lg:inset-y-0 lg:left-[354px] lg:right-[26px] lg:px-0 lg:pt-[27px] lg:pb-[25px]">
                            <h2 class="font-poppins font-title text-white text-xl lg:text-[27px] leading-[1.5] mb-3">
                        <span class="relative inline-block">
                            {{-- Barra vermelha atrás do título (tablet/desktop) --}}
                            <span aria-hidden="true"
                                  class="absolute -left-2 -right-6 inset-y-0 hidden md:block
                                         bg-gradient-to-r from-davi-red to-transparent"></span>
                            <span class="relative">Conheça a consultoria</span>
                        </span>
                            </h2>
                            <p class="text-davi-text font-body text-sm lg:text-[15px] leading-relaxed mb-5 lg:mb-0">
                                Conheça o acompanhamento individual,<br class="hidden lg:inline">
                                descubra como funciona e o que faz<br class="hidden lg:inline">
                                parte da sua jornada de evolução.
                            </p>
                            {{-- No desktop o botão vai para o canto inferior direito --}}
                            <div class="lg:mt-auto lg:self-end">
                                <a href="{{ route('landing') }}" class="btn-outline text-base lg:text-lg group lg:w-[198px] lg:h-[48px] lg:px-0 lg:py-0">
                                    Ver o site
                                    <span class="ml-2 transition-transform group-hover:translate-x-1">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== CARD 2 — Chatbot IA ==================== --}}
                <div class="relative lg:w-[780px] lg:h-[347px]">
                    <img
                        src="{{ asset('images/card-desktop.png') }}"
                        alt=""
                        aria-hidden="true"
                        class="absolute inset-0 w-full h-full pointer-events-none hidden lg:block"
                    >

                    <div class="entry-card-mobile relative flex flex-col-reverse
                        lg:absolute lg:left-[23px] lg:top-[54px] lg:w-[734px] lg:h-[239px] lg:block">

                        <span aria-hidden="true" class="card-light" style="animation-delay:-2s"></span>

                        {{-- Fundo ambiente (direita, atrás do mascote) --}}
                        <img
                            src="{{ asset('images/fundo-card2-degrade.png') }}"
                            alt=""
                            aria-hidden="true"
                            class="absolute right-0 top-0 h-full w-auto rounded-r-[20px] pointer-events-none hidden lg:block"
                        >

                        {{-- Texto + botão --}}
                        <div class="relative z-10 flex flex-col px-6 py-5
                            lg:absolute lg:inset-y-0 lg:left-[36px] lg:w-[380px] lg:px-0 lg:pt-[33px] lg:pb-[24px]">
                            <h2 class="font-poppins font-title text-white text-xl lg:text-[27px] leading-[1.5] mb-3">
                        <span class="relative inline-block">
                            <span aria-hidden="true"
                                  class="absolute -left-2 -right-6 inset-y-0 hidden md:block
                                         bg-gradient-to-r from-davi-red to-transparent"></span>
                            <span class="relative">Converse com a IA do Davi</span>
                        </span>
                            </h2>
                            <p class="text-davi-text font-body text-sm lg:text-[15px] leading-relaxed mb-5 lg:mb-0">
                                Tire suas dúvidas e conte um pouco sobre seus<br class="hidden lg:inline">
                                objetivos. Assim, o Davi conhece seu momento<br class="hidden lg:inline">
                                antes de conversar com você.
                            </p>
                            <div class="flex items-center gap-4 lg:mt-auto">
                                <a href="{{ route('chatbot') }}" class="btn-primary text-base lg:text-lg group lg:w-[198px] lg:h-[48px] lg:px-0 lg:py-0">
                                    Iniciar conversa
                                    <span class="ml-2 transition-transform group-hover:translate-x-1">→</span>
                                </a>
                                <span class="flex items-center gap-1.5 text-davi-red text-xs font-normal uppercase">
                            <span class="w-2 h-2 rounded-full bg-davi-red inline-block"></span>
                            Cerca de 2 min
                        </span>
                            </div>
                        </div>

                        {{-- Mascote: cabeça vaza para cima; a base é cortada na parte de dentro da borda, como a foto do card 1 --}}
                        <div class="entry-mascot relative w-full h-[235px] shrink-0 z-20 flex items-end justify-center pointer-events-none
                            lg:absolute lg:right-[16px] lg:bottom-[-6px] lg:w-auto lg:h-[355px] lg:justify-end lg:[clip-path:inset(-600px_-600px_10px_-600px)]">
                            <img
                                src="{{ asset('images/mini-xavier.webp') }}"
                                alt="Mini Xavier, o assistente virtual do Davi"
                                class="h-full w-auto object-contain drop-shadow-2xl"
                            >
                            {{-- Brilho vermelho atrás da cabeça --}}
                            <div class="absolute top-2 left-1/2 -translate-x-1/2 w-28 h-28 rounded-full
                                bg-davi-red/25 blur-3xl pointer-events-none lg:top-0"></div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ===== RODAPÉ ===== --}}
            <footer class="relative z-10 mt-auto pb-4 pt-10 lg:pt-6 text-center w-full px-6">
                <p class="text-davi-silver/60 text-[11px] lg:text-xs leading-relaxed max-w-lg mx-auto">
                    Suas respostas serão utilizadas conforme nossa
                    <a href="{{ route('privacy') }}" class="underline hover:text-white transition-colors">Política de Privacidade</a>.
                </p>
            </footer>

        </div>{{-- /entry-stage --}}

    </main>
@endsection
