@extends('layouts.app')

@section('title', 'Davi Xavier — Team DXavier')
@section('meta_description', 'Conheça a consultoria esportiva do Davi Xavier ou converse com a IA para tirar suas dúvidas.')

@section('content')
    <main class="relative flex flex-col items-center min-h-screen bg-davi-black overflow-hidden lg:justify-center">

        {{-- ===== FAIXA CINZA CENTRAL — luz suave atrás dos cards ===== --}}
        <div aria-hidden="true"
             class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-[1000px] pointer-events-none hidden lg:block
                bg-[linear-gradient(90deg,rgba(255,255,255,0)_0%,rgba(255,255,255,0.043)_35%,rgba(255,255,255,0.043)_65%,rgba(255,255,255,0)_100%)]"></div>

        {{-- ===== MARCA D'ÁGUA — logo grande na esquerda (tamanho original, cortado pela borda da tela) ===== --}}
        <img
            src="{{ asset('images/logo-grande-desktop.png') }}"
            alt=""
            aria-hidden="true"
            class="absolute left-0 top-0 h-[1080px] w-auto max-w-none pointer-events-none hidden lg:block"
        >

        {{-- ===== BLOOM — brilho vermelho na direita ===== --}}
        <img
            src="{{ asset('images/bloom-desktop.png') }}"
            alt=""
            aria-hidden="true"
            class="absolute right-[-150px] top-1/2 -translate-y-1/2 h-[1080px] w-auto max-w-none brightness-150 pointer-events-none hidden lg:block"
        >

        {{-- ===== PALCO: tudo que precisa caber na tela. No desktop o CSS (.entry-stage) reduz o conjunto conforme a altura da janela ===== --}}
        <div class="entry-stage relative z-10 flex flex-col items-center flex-1 w-full">

            {{-- ===== LOGO TOPO ===== --}}
            <div class="relative z-20 mt-6 mb-6 lg:mt-4 lg:mb-0">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Team DXavier"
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
                                alt="Davi Xavier"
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
                            <span class="relative">Conhecer a consultoria</span>
                        </span>
                            </h2>
                            <p class="text-davi-text font-body text-sm lg:text-[15px] leading-relaxed mb-5 lg:mb-0">
                                Veja como funciona o acompanhamento,<br class="hidden lg:inline">
                                quem está por trás e o que está incluído.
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
                                Tire suas dúvidas e responda algumas perguntas<br class="hidden lg:inline">
                                rápidas. Assim o Davi entende o seu momento e<br class="hidden lg:inline">
                                indica o melhor caminho.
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

                        {{-- Mascote: pés no fundo do card, cabeça vaza para cima --}}
                        <div class="entry-mascot relative w-full h-[235px] shrink-0 z-20 flex items-end justify-center pointer-events-none
                            lg:absolute lg:right-[16px] lg:bottom-[-6px] lg:w-auto lg:h-[355px] lg:justify-end">
                            <img
                                src="{{ asset('images/mini-xavier.webp') }}"
                                alt="Mascote DXavier"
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
                    Ao iniciar a conversa, você concorda com o uso das suas respostas apenas para o atendimento.
                    <a href="#" class="underline hover:text-white transition-colors">Política de privacidade</a>.
                </p>
            </footer>

        </div>{{-- /entry-stage --}}

    </main>
@endsection
