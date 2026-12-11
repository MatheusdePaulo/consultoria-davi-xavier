{{-- =====================================================================
     RESULTADOS / GALERIA — Landing (desktop 1920×810 / mobile provisório)

     As fotos vêm de Painel → Resultados (aprovadas e com termo assinado). Formato de cada item:
       'layout' => 'unica' | 'x2' | 'x3' | 'x4' | 'pizza'
            unica = 1 imagem (antes/depois na mesma foto)    x2 = 2 lado a lado
            x3    = 3 lado a lado   x4 = 4 lado a lado   pizza = 4 em grade 2×2
       'images' => ['images/resultados/aluno-01.jpg', ...]   (uma por "pedaço" do layout)
       'tempo'  => '6 meses'   (opcional) tempo da transformação, em pincelada no centro do card
       Sem 'images' (ou menos imagens que pedaços), o pedaço mostra o placeholder.
     Só publique fotos com autorização POR ESCRITO de cada aluno (LGPD).
     As 6 fotos que eram fixas aqui foram para o painel com: php artisan app:import-site-results
     ===================================================================== --}}
@php
    // O link do WhatsApp vem do index.blade.php ($whatsappUrl). Sem ele, o botão fica com '#'.
    $whatsappUrl = $whatsappUrl ?? '#';

    // Os antes/depois vêm do painel (Resultados aprovados e com termo). Sem nenhum, ficam 3 cards de espera.
    $resultados = isset($siteContent) ? $siteContent->results() : [];
    if ($resultados === []) {
        $resultados = array_fill(0, 3, ['label' => 'Resultado de aluno', 'layout' => 'unica', 'images' => [], 'tempo' => null]);
    }

    $grades = [
        'unica' => ['cols' => 'grid-cols-1',            'n' => 1],
        'x2'    => ['cols' => 'grid-cols-2',            'n' => 2],
        'x3'    => ['cols' => 'grid-cols-3',            'n' => 3],
        'x4'    => ['cols' => 'grid-cols-4',            'n' => 4],
        'pizza' => ['cols' => 'grid-cols-2 grid-rows-2', 'n' => 4],
    ];
@endphp

<section id="resultados" class="relative bg-davi-black overflow-hidden lg:flex lg:justify-center">
    <div id="res-stage" data-lp-stage
         class="lp-stage relative w-full py-14 lg:py-0 lg:w-[1920px] lg:h-[810px] lg:shrink-0">

        {{-- Setas pulsando (rolam para o carrossel) --}}
        {{-- (no desktop as setinhas ficam no fim da hero; no celular não há setinhas; aqui só no tablet) --}}
        <a href="#res-carrossel" aria-label="Ver os resultados"
           class="block max-sm:hidden lg:hidden mx-auto w-14 h-10">
            <svg viewBox="0 0 80 56" class="res-chev w-full h-full" aria-hidden="true">
                <path d="M16 6 L40 24 L64 6"/><path d="M16 20 L40 38 L64 20"/><path d="M16 34 L40 52 L64 34"/>
            </svg>
        </a>

        {{-- Título --}}
        <h2 class="mt-6 max-sm:mt-0 px-6 text-center font-title-anton uppercase text-white text-[27px] sm:text-5xl leading-[1.12]
                   lg:mt-0 lg:px-0 lg:absolute lg:inset-x-0 lg:top-[64px] lg:text-[72px] lg:leading-[81px]">
            A evolução de quem<br>
            <span class="text-davi-red">já faz parte da TEAM DXavier</span>
        </h2>

        {{-- Carrossel --}}
        <div id="res-carrossel"
             class="res-vp mt-8 overflow-hidden select-none
                    lg:mt-0 lg:absolute lg:left-0 lg:top-[250px] lg:w-[1920px] lg:h-[380px] lg:cursor-grab lg:select-none"
             style="touch-action: pan-y;">
            <ul id="res-track" class="flex gap-4 will-change-transform lg:gap-[32px] lg:absolute lg:left-0 lg:top-0 lg:will-change-transform">
                @foreach ($resultados as $idx => $item)
                    @php $g = $grades[$item['layout']] ?? $grades['unica']; @endphp
                    <li class="shrink-0 w-[280px] sm:w-[365px] pt-[21px]">
                        <div class="border-t border-white/20"></div>
                        <p class="mt-[19px] h-6 text-center font-body font-medium text-base leading-6 text-white/85">{{ $item['label'] }}</p>

                        <div class="relative mt-[18px] aspect-[365/265] overflow-hidden bg-black">
                            <div class="grid {{ $g['cols'] }} gap-[3px] w-full h-full">
                                @for ($i = 0; $i < $g['n']; $i++)
                                    @if (!empty($item['images'][$i]))
                                        <img src="{{ asset($item['images'][$i]) }}" alt="Registros de evolução física de aluno da TEAM DXavier{{ $g['n'] === 2 ? ($i === 0 ? ' (antes)' : ' (depois)') : '' }}"
                                             class="w-full h-full object-cover pointer-events-none select-none" draggable="false" loading="lazy" decoding="async">
                                    @else
                                        <div class="flex flex-col items-center justify-center w-full h-full bg-[#363636] text-center text-[#8a8a8a] font-poppins font-semibold text-[11px] leading-[14px] uppercase">
                                            @if ($g['n'] === 1)
                                                Foto antes / depois<br><span class="normal-case font-semibold">aguardando autorização</span>
                                            @else
                                                Foto {{ $i + 1 }}
                                            @endif
                                        </div>
                                    @endif
                                @endfor
                            </div>

                            <span class="absolute left-3 {{ $item['layout'] === 'pizza' ? 'top-3' : 'bottom-3' }} w-20 h-7 rounded bg-davi-red text-white font-poppins font-bold text-xs leading-7 text-center">ANTES</span>
                            <span class="absolute right-3 bottom-3 w-20 h-7 rounded bg-davi-red text-white font-poppins font-bold text-xs leading-7 text-center">DEPOIS</span>

                            {{-- Tempo da transformação: fundo de pincelada, alternando preta (cards ímpares) e branca (cards pares) --}}
                            @if (!empty($item['tempo']))
                                @php $brushDark = $idx % 2 === 0; @endphp
                                <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 px-4 py-3 {{ $brushDark ? 'text-white' : 'text-black' }} font-poppins font-bold text-xs tracking-[0.14em] uppercase whitespace-nowrap">
                                    <span class="res-brush {{ $brushDark ? 'bg-black' : 'bg-white' }}"></span><span class="relative">{{ $item['tempo'] }}</span>
                                </span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Esmaecido nas pontas (desktop) --}}
        <div aria-hidden="true" class="hidden lg:block absolute left-0 top-[250px] w-[200px] h-[380px] pointer-events-none bg-gradient-to-r from-black to-transparent"></div>
        <div aria-hidden="true" class="hidden lg:block absolute right-0 top-[250px] w-[200px] h-[380px] pointer-events-none bg-gradient-to-l from-black to-transparent"></div>

        {{-- CTA --}}
        <div class="mt-10 px-6 flex justify-center lg:mt-0 lg:px-0 lg:absolute lg:left-[780px] lg:top-[670px] lg:w-[360px] lg:block">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
               class="btn-primary w-full max-w-[360px] h-14 lg:w-[360px] lg:h-[72px] px-0 py-0 text-base lg:text-lg">
                Chamar o Davi no WhatsApp <span class="ml-2" aria-hidden="true">→</span>
            </a>
        </div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('res-stage');
            var vp = document.getElementById('res-carrossel');
            var track = document.getElementById('res-track');
            if (!stage || !vp || !track) return;

            var mq = window.matchMedia('(min-width: 1024px)');
            var PITCH = 365 + 32, START = 197, SPEED = 45;   // desktop (px do palco de 1920)
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var z = 1, x = 0, dragging = false, paused = false, visible = true, lastX = 0, last = performance.now();
            var total = 0, pos0 = 0, wasDesktop = null;

            // encaixa o palco de 1920px na largura da janela (só desktop)
            function fit() {
                if (!mq.matches) { stage.style.zoom = ''; z = 1; }
                else {
                    z = Math.min(1, document.documentElement.clientWidth / 1920);
                    stage.style.zoom = z.toFixed(4);
                }
                measure();
            }

            // cópias para o loop infinito (2 conjuntos antes e 2 depois) — em todas as telas
            var orig = [].slice.call(track.children), N = orig.length;
            function copies() {
                return orig.map(function (li) {
                    var c = li.cloneNode(true);
                    c.setAttribute('aria-hidden', 'true');
                    return c;
                });
            }
            for (var k = 0; k < 2; k++) {
                var before = document.createDocumentFragment(), after = document.createDocumentFragment();
                copies().forEach(function (c) { before.appendChild(c); });
                copies().forEach(function (c) { after.appendChild(c); });
                track.insertBefore(before, track.firstChild);
                track.appendChild(after);
            }

            // desktop: medidas fixas do Figma. Mobile/tablet: mede os cards e começa com o 1º centralizado
            function measure() {
                var desktop = mq.matches, oldTotal = total, oldPos0 = pos0;
                if (desktop) {
                    total = N * PITCH;
                    pos0 = START - 2 * total;
                } else {
                    var pitch = orig[1] ? orig[1].offsetLeft - orig[0].offsetLeft : orig[0].offsetWidth + 16;
                    total = N * pitch;
                    pos0 = vp.clientWidth / 2 - (2 * total + orig[0].offsetWidth / 2);
                }
                if (wasDesktop !== desktop || !oldTotal) x = pos0;          // trocou de modo: recomeça no 1º
                else x = pos0 - ((oldPos0 - x) / oldTotal) * total;         // só redimensionou: mantém o ponto
                wasDesktop = desktop;
                wrap();
            }
            function wrap() { while (x > pos0) x -= total; while (x < pos0 - total) x += total; }
            function frame(t) {
                var dt = Math.min(0.05, (t - last) / 1000); last = t;
                if (!visible && !dragging) { requestAnimationFrame(frame); return; }   // fora da tela: não redesenha
                var hoverPause = paused && mq.matches;                      // no toque não existe "hover"
                if (!reduce && !hoverPause && !dragging && visible) x -= SPEED * dt;
                wrap();
                track.style.transform = 'translate3d(' + x + 'px,0,0)';
                requestAnimationFrame(frame);
            }
            vp.addEventListener('mouseenter', function () { paused = true; });
            vp.addEventListener('mouseleave', function () { paused = false; });
            vp.addEventListener('pointerdown', function (e) {
                if (e.pointerType === 'mouse' && e.button !== 0) return;
                dragging = true; lastX = e.clientX; vp.classList.add('cursor-grabbing'); vp.setPointerCapture(e.pointerId);
            });
            vp.addEventListener('pointermove', function (e) {
                if (!dragging) return;
                x += (e.clientX - lastX) / z; lastX = e.clientX; wrap();
            });
            function end() { dragging = false; vp.classList.remove('cursor-grabbing'); }
            vp.addEventListener('pointerup', end);
            vp.addEventListener('pointercancel', end);   // rolou a página na vertical: solta o carrossel
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(stage);
            }
            fit();
            // No celular a barra do navegador aparece/some ao rolar e dispara "resize" só de altura:
            // remedir nessa hora força o navegador a recalcular a página no meio da animação (travadinha).
            var lastW = document.documentElement.clientWidth;
            window.addEventListener('resize', function () {
                var w = document.documentElement.clientWidth;
                if (w === lastW) return;
                lastW = w; fit();
            });
            if (mq.addEventListener) mq.addEventListener('change', fit);
            requestAnimationFrame(frame);
        })();
    </script>
</section>
