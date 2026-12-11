{{-- =====================================================================
     MOTIVAÇÃO — "Nunca mais se sinta perdido…" (desktop 1920×1181 / mobile provisório)
     O link do WhatsApp vem de $whatsappUrl (definido no index.blade.php).
     ===================================================================== --}}
@php
    $whatsappUrl = $whatsappUrl ?? '#';
    $beneficios = [
        ['Acompanhamento individual', ' pensado para a sua rotina, o seu histórico e o seu objetivo, sem fórmula pronta.'],
        ['Suporte direto no WhatsApp', ' para tirar dúvidas, enviar feedbacks e pedir ajustes quando precisar.'],
        ['Ajustes ao longo do caminho', ' com consultas e feedbacks periódicos para acompanhar a sua evolução.'],
    ];
@endphp

<section id="motivacao" class="relative bg-davi-black overflow-hidden lg:flex lg:justify-center">
    <div id="mot-stage" class="lp-stage relative w-full py-16 lg:py-0 lg:w-[1920px] lg:h-[1181px] lg:shrink-0">

        {{-- Marca d'água "EVOLUÇÃO" (só contorno) + brilho vermelho atrás do título --}}
        <div aria-hidden="true" class="hidden lg:block absolute inset-x-0 top-[62px] text-center font-title-anton uppercase text-[388px] leading-[1] tracking-[0.04em] pl-[0.04em] select-none pointer-events-none mot-outline">Evolução</div>
        <div aria-hidden="true" class="hidden lg:block absolute left-[660px] top-[40px] w-[600px] h-[680px] pointer-events-none"
             style="background: radial-gradient(ellipse at center, rgba(225,6,0,.2) 0%, rgba(225,6,0,.08) 45%, transparent 70%)"></div>

        {{-- Título + texto --}}
        <div class="relative px-6 text-center lg:px-0 lg:absolute lg:inset-x-0 lg:top-[113px]">
            <h2 class="font-title-anton uppercase text-white text-[34px] max-sm:text-left sm:text-6xl leading-[1.12] lg:text-[80px] lg:leading-[89px]">
                Nunca mais se sinta perdido,<br>
                estagnado ou desmotivado<br>
                na sua <span class="text-davi-red">evolução</span>
            </h2>

            <div class="mx-auto mt-6 lg:mt-[33px] max-w-[800px] max-sm:text-left font-body text-sm sm:text-base lg:text-[18px] leading-relaxed lg:leading-[28.8px] text-white/85 space-y-5 lg:space-y-[29px]">
                <p>Sem acompanhamento, é fácil seguir uma rotina genérica ou montada por conta própria, <strong class="font-semibold text-white">sem saber se faz sentido para o seu corpo e para o seu objetivo.</strong></p>
                <p>Aqui você tem alguém do seu lado, que conhece a sua rotina e ajusta o caminho com você. <strong class="font-semibold text-white">Cada pessoa evolui no seu tempo.</strong></p>
            </div>
        </div>

        {{-- Bloco "o que você tem" --}}
        <div class="relative mt-12 px-6 flex flex-col gap-8 lg:mt-0 lg:px-0 lg:block">
            {{-- Desktop: título em 4 linhas + frase de apoio, centralizados na altura dos 3 cards (649 → 977) --}}
            <div class="lg:absolute lg:left-[360px] lg:top-[668px] lg:w-[560px]">
                <h3 class="font-title-anton uppercase text-white text-[28px] sm:text-4xl sm:text-center leading-[1.18]
                           lg:text-left lg:text-[42px] lg:tracking-[-0.01em] lg:leading-[52px] lg:whitespace-nowrap">
                    Na consultoria do Davi,<br>
                    você não passa<br class="hidden lg:inline"> por isso sozinho.<br>
                    <span class="text-davi-red">Veja o que você tem:</span>
                </h3>
                <p class="mt-3 sm:text-center lg:text-left lg:mt-6 font-body text-sm sm:text-base lg:text-[18px] leading-relaxed lg:leading-[28.8px] text-white/85">
                    São 12 meses lado a lado, com suporte e retornos para você manter a constância no seu ritmo.
                </p>
            </div>

            <ul class="flex flex-col gap-4 sm:w-full sm:max-w-[575px] sm:mx-auto lg:gap-0 lg:max-w-none lg:mx-0">
                @foreach ($beneficios as $i => $b)
                    @php $top = [649, 765.5, 882][$i]; @endphp
                    <li class="mot-card relative flex items-start gap-3 rounded-[14px] border border-[#222] bg-[#111] px-5 py-5
                               lg:absolute lg:top-[var(--t)] lg:left-[974px] lg:w-[575px] lg:h-[95px] lg:items-center lg:px-[22px] lg:py-0 lg:gap-[14px]"
                        style="--d: {{ $i * 160 }}ms; --t: {{ $top }}px">
                        <svg viewBox="0 0 24 24" class="shrink-0 w-5 h-5 lg:w-[22px] lg:h-[22px] text-davi-red" aria-hidden="true">
                            <path d="M4 12.5 L9.5 18 L20 6.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <p class="font-body text-sm lg:text-base leading-relaxed lg:leading-6 text-davi-text">
                            <strong class="font-semibold text-davi-red">{{ $b[0] }}</strong>{{ $b[1] }}
                        </p>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- CTA --}}
        <div class="relative mt-10 px-6 flex justify-center lg:mt-0 lg:px-0 lg:absolute lg:left-[795px] lg:top-[1037px]">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
               class="btn-primary w-full max-w-[330px] h-14 lg:w-[330px] lg:h-[68px] px-0 py-0 text-base lg:text-lg">
                Chamar o Davi no WhatsApp <span class="ml-2" aria-hidden="true">→</span>
            </a>
        </div>

        {{-- Linha vermelha esmaecida na base (separa do Footer) — todas as telas --}}
        <div aria-hidden="true" class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[85%] max-w-[696px] h-px bg-gradient-to-r from-transparent via-davi-red to-transparent
                                       lg:bottom-auto lg:translate-x-0 lg:left-[612px] lg:top-[1296px] lg:w-[696px] lg:max-w-none"></div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('mot-stage');
            if (!stage) return;
            function fit() {
                if (window.innerWidth < 1024) { stage.style.zoom = ''; return; }
                stage.style.zoom = Math.min(1, document.documentElement.clientWidth / 1920, window.innerHeight / 1297).toFixed(4);
            }
            fit();
            window.addEventListener('resize', fit);
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (en, ob) {
                    if (en[0].isIntersecting) { stage.classList.add('mot-vis'); ob.disconnect(); }
                }, { threshold: 0.2 }).observe(stage);
            } else { stage.classList.add('mot-vis'); }
        })();
    </script>
</section>
