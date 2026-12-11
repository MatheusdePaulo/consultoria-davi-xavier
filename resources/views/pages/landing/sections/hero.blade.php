{{-- =====================================================================
     HERO — Landing (desktop 1920×1062 / mobile provisório)
     Imagem: public/images/img-hero.png (1920×1062, SEM título — o título é texto de verdade, abaixo).
     Desktop: um "palco" de 1920×1062 que o CSS (.hero-stage) reduz em degraus
     conforme a largura da janela, então a hero sempre mostra tudo proporcional.
     ===================================================================== --}}
<section id="hero" class="relative bg-davi-black overflow-hidden">

    {{-- ===================== DESKTOP (lg+) ===================== --}}
    <div class="hero-desktop hidden lg:flex justify-center">
        <div id="hero-stage" class="hero-stage relative shrink-0 w-[1920px] h-[1062px]">

            {{-- Fundo: Davi (a imagem não traz texto) --}}
            <img
                src="{{ asset('images/img-hero.png') }}"
                alt=""
                aria-hidden="true"
                class="hero-bg absolute top-0 left-1/2 -translate-x-1/2 w-[1920px] h-full object-cover brightness-[.78] saturate-[.9] select-none pointer-events-none"
                fetchpriority="high"
            >

            {{-- Título (antes vinha desenhado na imagem; mesma posição e tamanho do layout anterior) --}}
            <h1 class="absolute left-[80px] top-[259px] z-10 font-title-anton uppercase text-white text-[104px] leading-[107px]">
                Sua evolução<br>merece<br>
                <span class="text-davi-red">acompanhamento<br>de verdade.</span>
            </h1>

            {{-- Logo --}}
            <a href="{{ route('landing') }}" class="absolute left-[80px] top-[56px] z-10" aria-label="Team DXavier">
                <img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-[68px] w-auto">
            </a>

            {{-- Eyebrow --}}
            <p class="absolute left-[86px] top-[216px] z-10 flex items-center gap-[8px]
                      font-poppins font-semibold text-[30px] leading-[36px] tracking-[0.12em] text-davi-red uppercase">
                <span aria-hidden="true" class="block w-10 h-[2px] bg-davi-red"></span>
                Evolução contínua
            </p>

            {{-- Parágrafo --}}
            <p class="absolute left-[80px] top-[728px] z-10 w-[780px]
                      font-body text-[22px] leading-[33px] text-davi-text">
                Um acompanhamento individual que respeita seu momento, seus objetivos e seu processo de evolução.
            </p>

            {{-- Botões --}}
            <div class="absolute left-[80px] top-[835px] z-10 flex gap-[39px]">
                <a href="{{ route('chatbot', ['de' => 'site']) }}" class="btn-primary w-[332px] h-[68px] px-0 py-0 text-lg">
                    Comece sua jornada
                </a>
                <a href="#sobre" class="btn-outline w-[332px] h-[68px] px-0 py-0 text-lg">
                    Conhecer a consultoria
                </a>
            </div>

            {{-- Chips --}}
            <p class="absolute left-[80px] top-[925px] z-10 font-body text-base leading-6 text-davi-silver whitespace-nowrap">
                Atendimento online e presencial
                <span aria-hidden="true" class="mx-[6px]">|</span>
                Plano individual
                <span aria-hidden="true" class="mx-[6px]">|</span>
                Acompanhamento contínuo
            </p>

            {{-- Setinhas "tem mais site para baixo": no fim da hero, para aparecerem já na primeira tela --}}
            <a href="#res-carrossel" aria-label="Ver os resultados" class="absolute left-1/2 -translate-x-1/2 bottom-[22px] z-10 w-[112px] h-[78px]">
                <svg viewBox="0 0 80 56" class="res-chev w-full h-full" aria-hidden="true">
                    <path d="M16 6 L40 24 L64 6"/><path d="M16 20 L40 38 L64 20"/><path d="M16 34 L40 52 L64 34"/>
                </svg>
            </a>
        </div>
    </div>

    {{-- Encaixa o palco na janela (largura E altura) antes da primeira pintura. Sem JS, o CSS (.hero-stage) escala só pela largura. --}}
    <script>
        (function () {
            var stage = document.getElementById('hero-stage');
            if (!stage) return;
            function fit() {
                if (window.innerWidth < 1024) { stage.style.zoom = ''; stage.style.width = ''; return; }
                var vw = document.documentElement.clientWidth;
                var z = Math.min(1, vw / 1920, window.innerHeight / 1062);
                stage.style.zoom = z.toFixed(4);
                // quando a altura limita o zoom, o palco ficaria mais estreito que a tela (faixas pretas dos lados):
                // alarga o palco só um pouco (até 120px de cada lado) para os textos chegarem mais perto da borda.
                // Em tela larga / zoom do navegador reduzido, o palco fica em 1920 centralizado (textos junto da imagem).
                var w = z < 1 ? Math.min(2160, Math.max(1920, Math.ceil(vw / z))) : 1920;
                stage.style.width = w + 'px';
            }
            fit();
            window.addEventListener('resize', fit);
        })();
    </script>

    {{-- ===================== MOBILE / TABLET (provisório) =====================
         Mobile (<640px): ocupa pelo menos a primeira tela (100svh):
         textos → CTAs → imagem (sem setinhas no celular).
         A imagem tem tamanho pela LARGURA do celular, não pelo espaço que sobra: no iPhone as barras
         do Safari e a fonte maior deixavam quase nada de sobra e a foto ficava minúscula. --}}
    <div class="lg:hidden px-6 pt-6 pb-0 max-sm:min-h-[100svh] max-sm:flex max-sm:flex-col max-sm:pt-4">
        <a href="{{ route('landing') }}" class="inline-block self-start mb-8 max-sm:mb-4" aria-label="Team DXavier">
            <img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-12 max-sm:h-10 w-auto">
        </a>

        <p class="flex items-center gap-2 sm:justify-center font-poppins font-semibold text-sm tracking-[0.14em] text-davi-red uppercase mb-3">
            <span aria-hidden="true" class="block w-6 h-[2px] bg-davi-red"></span>
            Evolução contínua
        </p>

        {{-- Um único <h1> no HTML (o do desktop); aqui o mesmo título é heading só para leitores de tela. --}}
        <p role="heading" aria-level="1" class="font-title-anton uppercase text-white text-[34px] sm:text-6xl sm:text-center leading-[1.02] mb-5 max-sm:mb-3">
            Sua evolução<br>merece<br>
            <span class="text-davi-red">acompanhamento<br>de verdade.</span>
        </p>

        <p class="font-body text-base text-davi-text leading-relaxed mb-6 max-sm:mb-4 max-w-md sm:mx-auto sm:text-center">
            Um acompanhamento individual que respeita seu momento, seus objetivos e seu processo de evolução.
        </p>

        <div class="flex flex-col gap-3 max-sm:gap-2 max-w-sm mb-5 max-sm:mb-3 sm:max-w-none sm:flex-row sm:justify-center sm:gap-4">
            <a href="{{ route('chatbot', ['de' => 'site']) }}" class="btn-primary h-14 max-sm:h-12 sm:w-[280px] px-0 py-0 text-base">Comece sua jornada</a>
            <a href="#sobre" class="btn-outline h-14 max-sm:h-12 sm:w-[280px] px-0 py-0 text-base">Conhecer a consultoria</a>
        </div>

        <p class="font-body text-xs text-davi-silver leading-relaxed mb-8 max-sm:mb-2 sm:text-center">
            Atendimento online e presencial | Plano individual | Acompanhamento contínuo
        </p>

        {{-- Só a parte direita da imagem (Davi de camisa azul): a moldura mostra os 960×1062 px da direita
             da img-hero.png (1920×1062), em qualquer largura de tela. Se trocar a imagem, ajuste o aspect. --}}
        {{-- No mobile: 72% da largura da tela (até 300px), mantendo a proporção --}}
        <div class="max-sm:flex-1 max-sm:flex max-sm:justify-center">
            <div class="hero-img-frame relative mx-auto w-full max-w-[520px] aspect-[960/1062] overflow-hidden max-sm:w-[72vw] max-sm:max-w-[300px]">
                <img src="{{ asset('images/img-hero.png') }}" alt="Davi Xavier, fundador da TEAM DXavier"
                     class="hero-img-mobile absolute right-0 top-0 h-full w-auto max-w-none">
            </div>
        </div>
    </div>
</section>
