{{-- =====================================================================
     SERVIÇOS — "Acompanhamento personalizado" (desktop 1920×1290 / mobile provisório)
     Imagem: public/images/davi-xavier-celular-transparente.webp (1208×1302): cópia da davi-xavier-celular.webp com o fundo preto já transparente.
     Só o mix-blend-lighten não bastava: no iPhone o Safari não mistura com o painel cinza (feito com clip-path) e o fundo preto aparecia.
     Projeto padrão = 12 MESES (sem escolha de plano 3/6/12 nesta versão).
     O link do WhatsApp vem de $whatsappUrl (definido no index.blade.php).
     ===================================================================== --}}
@php
    $whatsappUrl = $whatsappUrl ?? '#';
    $passos = [
        // Cada texto cabe em 3 linhas no desktop: cards da mesma altura do layout (124px) e espaço igual entre eles.
        ['Tudo começa com você.',                ' Conheço sua rotina, seu histórico e seus objetivos, com fotos e medidas do seu ponto de partida.'],
        ['Você não fica sozinho no processo.',   ' Com encontros e retornos regulares, acompanho sua evolução.'],
        ['Suporte que faz parte da sua rotina.', ' Acompanhe seus registros pelo aplicativo e fale direto comigo pelo WhatsApp.'],
    ];
@endphp

<section id="servicos" class="relative bg-davi-black overflow-hidden lg:flex lg:justify-center">
    <div id="serv-stage" class="serv-stage lp-stage relative w-full lg:w-[1920px] lg:h-[1250px] lg:shrink-0">

        {{-- Painel cinza com o recorte inferior (desktop) --}}
        <div aria-hidden="true" class="serv-panel hidden lg:block absolute top-0 -left-[3000px] w-[7920px] h-full bg-[#1e1e1e]"></div>
        {{-- Traço vermelho pulsando em cima do recorte (mobile/tablet: no degrau do meio do recorte em escada do .serv-stage) --}}
        <div aria-hidden="true" class="serv-line absolute left-[25%] bottom-[24px] w-[45.6%] sm:bottom-[32px]
                                       lg:left-[480px] lg:top-[1184px] lg:bottom-auto lg:w-[875px] h-px bg-gradient-to-r from-transparent via-davi-red to-transparent"></div>

        {{-- Brilho vermelho atrás do celular --}}
        <div aria-hidden="true" class="hidden lg:block absolute left-[1080px] top-[320px] w-[460px] h-[500px] rounded-full bg-davi-red/20 blur-[110px] pointer-events-none"></div>

        <div class="relative px-6 pt-16 pb-24 sm:pt-20 sm:pb-28 sm:max-w-[768px] sm:mx-auto lg:p-0 lg:mx-0 lg:max-w-none lg:static">

            {{-- Eyebrow --}}
            <p class="flex items-center gap-2 font-poppins font-semibold text-sm tracking-[0.14em] text-davi-red uppercase mb-3
                      lg:absolute lg:left-[118px] lg:top-[96px] lg:mb-0 lg:gap-[8px] lg:text-[30px] lg:leading-[36px] lg:tracking-[0.12em]">
                <span aria-hidden="true" class="block w-6 h-[2px] bg-davi-red lg:w-10"></span>
                Acompanhamento
            </p>

            {{-- Título --}}
            <h2 class="font-title-anton uppercase text-white text-[34px] sm:text-5xl leading-[1.1] mb-8
                       lg:absolute lg:left-[118px] lg:top-[138px] lg:mb-0 lg:text-[72px] lg:leading-[81px] lg:whitespace-nowrap">
                A sua evolução,<br>
                <span class="text-davi-red">de forma personalizada</span>
            </h2>

            {{-- Degraus --}}
            <div class="flex flex-col gap-12 sm:gap-10 lg:block">
                @foreach ($passos as $i => $p)
                    @php $tab = ['w-[85%] sm:w-[560px] sm:max-w-[85%]', 'w-[85%] self-end sm:w-[560px] sm:max-w-[85%]', 'w-full sm:w-[680px] sm:max-w-full'][$i]; @endphp
                    @php $pos = ['lg:left-[120px] lg:top-[331px] lg:w-[560px]', 'lg:left-[400px] lg:top-[490px] lg:w-[560px]', 'lg:left-[120px] lg:top-[650px] lg:w-[680px]'][$i]; @endphp
                    <div class="relative rounded-2xl bg-[#111111] px-6 py-5 {{ $tab }} lg:max-w-none lg:absolute {{ $pos }} lg:min-h-[106px] lg:flex lg:items-center lg:pl-[35px] lg:pr-[30px] lg:py-[17px]">
                        <span aria-hidden="true" class="absolute top-[-1px] h-[calc(100%+2px)] w-[2px] bg-davi-red {{ $i === 1 ? '-right-[3px]' : '-left-[3px]' }}"></span>
                        {{-- Número do degrau: no desktop fica fora do card, do mesmo lado do traço vermelho --}}
                        <span aria-hidden="true" class="serv-num block font-title-anton text-davi-red text-2xl leading-none mb-2
                            lg:mb-0 lg:absolute lg:top-1/2 lg:-translate-y-1/2 lg:text-[56px] {{ $i === 1 ? 'lg:left-full lg:ml-[22px]' : 'lg:right-full lg:mr-[22px]' }}"
                            style="--d: {{ $i * 0.4 }}s">{{ sprintf('%02d', $i + 1) }}</span>
                        <p class="font-body text-[15px] lg:text-[20px] leading-relaxed lg:leading-[30px] text-davi-text">
                            <strong class="font-bold text-white">{{ $p[0] }}</strong>{{ $p[1] }}
                        </p>
                        {{-- Conectores (mobile + tablet): mesmo traçado do desktop, presos ao card — saem do meio da lateral e descem até
                             o topo do próximo card (cards em escada: o 2º fica à direita). Altura = metade do card + o gap (mobile 3rem, tablet 2.5rem) --}}
                        @if ($i === 0)
                            <span aria-hidden="true" class="serv-con lg:hidden absolute left-full top-1/2 w-6 sm:w-12 h-[2px] bg-davi-red origin-left" style="--d: .2s"></span>
                            <span aria-hidden="true" class="serv-con serv-con-v lg:hidden absolute left-[calc(100%+22px)] sm:left-[calc(100%+46px)] top-1/2 w-[2px] h-[calc(50%+3rem)] sm:h-[calc(50%+2.5rem)] bg-davi-red origin-top" style="--d: .45s"></span>
                        @elseif ($i === 1)
                            <span aria-hidden="true" class="serv-con lg:hidden absolute right-full top-1/2 w-6 sm:w-12 h-[2px] bg-davi-red origin-right" style="--d: .8s"></span>
                            <span aria-hidden="true" class="serv-con serv-con-v lg:hidden absolute right-[calc(100%+22px)] sm:right-[calc(100%+46px)] top-1/2 w-[2px] h-[calc(50%+3rem)] sm:h-[calc(50%+2.5rem)] bg-davi-red origin-top" style="--d: 1.05s"></span>
                        @endif
                    </div>
                @endforeach

                {{-- Conectores (desktop): se "desenham" em sequência do card 1 ao 3 quando a seção aparece --}}
                <span aria-hidden="true" class="serv-con hidden lg:block absolute left-[680px] top-[382px] w-[65px] h-[2px] bg-davi-red origin-left" style="--d: .2s"></span>
                <span aria-hidden="true" class="serv-con serv-con-v hidden lg:block absolute left-[743px] top-[382px] w-[2px] h-[108px] bg-davi-red origin-top" style="--d: .45s"></span>
                <span aria-hidden="true" class="serv-con hidden lg:block absolute left-[293px] top-[549px] w-[107px] h-[2px] bg-davi-red origin-right" style="--d: .8s"></span>
                <span aria-hidden="true" class="serv-con serv-con-v hidden lg:block absolute left-[293px] top-[549px] w-[2px] h-[101px] bg-davi-red origin-top" style="--d: 1.05s"></span>
            </div>

            {{-- Celular + Davi: no mobile/tablet fica abaixo dos cards; no desktop é posicionado no palco (lado direito) --}}
            <img src="{{ asset('images/davi-xavier-celular-transparente.webp') }}" alt="Davi Xavier com o celular, ilustrando o acompanhamento digital da TEAM DXavier"
                 class="relative block mx-auto mt-10 w-full max-w-[420px] h-auto
                        mix-blend-lighten lg:max-w-none lg:mt-0 lg:mx-0 lg:absolute lg:left-[1190px] lg:top-[225px] lg:w-[671px] lg:h-[723px]"
                 loading="lazy">

            {{-- 12 MESES (projeto padrão) — centralizado no mobile/tablet, à esquerda no desktop --}}
            <div class="mt-10 text-center lg:text-left lg:mt-0 lg:absolute lg:left-[120px] lg:top-[827px] lg:w-[700px]">
                <p class="font-poppins font-semibold text-xs lg:text-sm tracking-[0.14em] text-davi-red uppercase mb-1">Projeto padrão</p>
                {{-- A régua e o texto abaixo acompanham a largura da frase (mobile/tablet); no desktop seguem o Figma (616px) --}}
                <div class="w-fit max-w-full mx-auto lg:w-auto lg:mx-0">
                <p class="font-title-anton uppercase text-white text-[30px] sm:text-4xl lg:text-[48px] leading-[1.1] lg:leading-[54px]">
                    12 meses de <span class="text-davi-red">acompanhamento</span>
                </p>

                <div class="mt-4" aria-hidden="true">
                    <div class="flex gap-[6px] lg:gap-2 lg:w-[616px]">
                        @for ($m = 1; $m <= 12; $m++)
                            @php $t = ($m - 1) / 11; $cor = sprintf('rgb(%d,%d,%d)', round(255 - 30 * $t), round(255 - 249 * $t), round(255 - 255 * $t)); @endphp
                            {{-- Mês 1 branco → Mês 12 vermelho (#E10600) --}}
                            <span class="mes-bar block flex-1 h-2 rounded-full" style="--i: {{ $m }}; background-color: {{ $cor }}"></span>
                        @endfor
                    </div>
                    <div class="mt-2 flex justify-between font-body text-xs lg:text-sm text-davi-silver lg:w-[616px]">
                        <span>Mês 1</span><span>Mês 12</span>
                    </div>
                </div>

                {{-- w-0 + min-w-full: o texto não alarga o bloco, só ocupa a largura da frase e quebra a linha --}}
                <p class="mt-3 w-0 min-w-full max-sm:text-right font-body text-sm lg:text-base leading-relaxed lg:leading-6 text-white/80 lg:min-w-0 lg:w-[616px]">
                    Evolução não se constrói da noite para o dia. Por isso, são 12 meses de acompanhamento, com suporte, retornos e continuidade.
                </p>
                </div>
            </div>

            {{-- CTA --}}
            <div class="mt-8 flex justify-center lg:block lg:mt-0 lg:absolute lg:left-[120px] lg:top-[1050px]">
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                   class="btn-primary w-full max-w-[420px] h-14 lg:w-[420px] lg:h-[72px] px-0 py-0 text-sm sm:text-base lg:text-lg">
                    Quero o acompanhamento de 12 meses <span class="ml-2" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('serv-stage');
            if (!stage) return;
            function fit() {
                if (window.innerWidth < 1024) { stage.style.zoom = ''; return; }
                // cabe só na largura (assim os textos ficam no tamanho real; a seção pode ser mais alta que a janela)
                stage.style.zoom = Math.min(1, document.documentElement.clientWidth / 1920).toFixed(4);
            }
            fit();
            window.addEventListener('resize', fit);
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (en, ob) {
                    if (en[0].isIntersecting) { stage.classList.add('serv-vis'); ob.disconnect(); }
                }, { threshold: 0.25 }).observe(stage);
            } else { stage.classList.add('serv-vis'); }
        })();
    </script>
</section>
