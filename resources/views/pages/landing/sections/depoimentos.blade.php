{{-- =====================================================================
     DEPOIMENTOS — Landing
       • Desktop (≥1024px): palco 1920×980 escalado, 3 cards por vez, setas + bolinhas + autoplay
       • Tablet  (640–1023px): carrossel infinito, 1 card central (340px) com vizinhos dos dois lados
       • Mobile  (<640px):   carrossel infinito, 1 card central (~78% da tela) com vizinhos dos dois lados
       Tablet e mobile: gira sozinho (pausa ao tocar / fora da tela), deslizar com o dedo,
       setas e contador "01 / 12" abaixo. Os cards de borda são clones (JS) para o loop não ter fim.

     COMO TROCAR OS PLACEHOLDERS PELOS PRINTS REAIS (só mexer na lista abaixo):
       cada item = ['image' => 'images/depoimentos/aluno-01.jpg', 'alt' => '...']
       O print mantém a proporção original.
       Item sem 'image' = card de exemplo (placeholder).
     Só publique mensagens com autorização POR ESCRITO de cada aluno (LGPD),
     e com rosto/nome/telefone cobertos quando não houver autorização para isso.
     O link do WhatsApp vem de $whatsappUrl (definido no index.blade.php).
     PAINEL (Fase 6): havendo avaliações APROVADAS e AUTORIZADAS em Painel → Avaliações, elas substituem
     os placeholders, no mesmo cartão de conversa: mensagens do aluno à esquerda, do Davi à direita (verde), e fotos.
     ===================================================================== --}}
@php
    $whatsappUrl = $whatsappUrl ?? '#';

    // Modelos de conversa só para os placeholders: in = recebida, out = enviada (nº de linhas), foto = bloco de foto
    $modelos = [
        [['in', 3], ['in', 2], ['out', 1], 'foto', ['out', 1]],
        [['in', 3], ['out', 2], ['in', 2], ['out', 1]],
        [['in', 3], ['out', 1], 'foto', ['in', 2], ['out', 1]],
    ];
    $alturas = [460, 380, 500];   // alturas dos placeholders no desktop (esq / meio / dir)

    $depoimentos = [];
    for ($i = 0; $i < 12; $i++) {
        $depoimentos[] = ['image' => null, 'alt' => '', 'h' => $alturas[$i % 3], 'msgs' => $modelos[$i % 3]];
    }

    $avaliacoes = isset($siteContent) ? $siteContent->reviews() : collect();
    $notas = isset($siteContent) ? $siteContent->reviewStats() : null;   // selo "★ 5,0 · 44 avaliações" (null = não mostra)
    if ($avaliacoes->isNotEmpty()) {
        $depoimentos = $avaliacoes->values()->map(fn ($review, $i) => [
            'image' => null, 'alt' => '', 'h' => $alturas[$i % 3], 'review' => $review,
        ])->all();
    }

    $total   = count($depoimentos);
    $paginas = (int) ceil($total / 3);
@endphp

<section id="depoimentos" class="relative bg-davi-black overflow-hidden lg:flex lg:justify-center">
    <div id="depo-stage" class="lp-stage relative w-full pt-14 pb-28 lg:py-0 lg:w-[1920px] lg:h-[980px] lg:shrink-0">

        {{-- Cabeçalho (desktop: com o selo de notas, sobe de 78 para 46px para não encostar no carrossel, que começa em 249px) --}}
        <div class="px-6 text-center lg:px-0 lg:absolute lg:inset-x-0 {{ $notas ? 'lg:top-[46px]' : 'lg:top-[78px]' }}">
            <p class="font-poppins font-semibold text-[11px] sm:text-sm lg:text-base tracking-[0.11em] text-white/80 uppercase">
                Quem faz parte da TEAM DXavier
            </p>
            <h2 class="mt-2 font-title-anton uppercase text-[40px] sm:text-6xl lg:text-[72px] leading-none lg:leading-[81px] tracking-[0.115em] lg:mt-[11px]">
                <span class="text-white">Experiências de quem</span><span class="inline-block w-3 sm:w-5 lg:w-[29px]"></span><span class="text-davi-red">vive o processo</span>
            </h2>
            <p class="mx-auto mt-3 max-w-[300px] sm:max-w-none lg:mt-[15px] font-body text-sm sm:text-base lg:text-lg tracking-[0.03em] lg:tracking-[0.045em] text-white/80">
                Mensagens reais, publicadas com autorização. Resultados variam de pessoa para pessoa.
            </p>

            {{-- Selo de notas: estrelas preenchidas na proporção da média (ex.: 4,6 = 92%) --}}
            @if ($notas)
                <p class="mt-4 lg:mt-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-4 h-9 lg:h-8 font-poppins text-sm text-white/80">
                    <span class="relative inline-block text-base leading-none tracking-[2px]" aria-hidden="true">
                        <span class="text-white/20">★★★★★</span>
                        <span class="absolute inset-0 overflow-hidden whitespace-nowrap text-[#fbbf24]" style="width: {{ $notas['average'] / 5 * 100 }}%">★★★★★</span>
                    </span>
                    <strong class="font-bold text-white">{{ number_format($notas['average'], 1, ',', '') }}</strong>
                    <span class="text-white/40" aria-hidden="true">·</span>
                    <span>{{ $notas['count'] }} avaliações de alunos</span>
                    <span class="sr-only">Nota média {{ number_format($notas['average'], 1, ',', '') }} de 5</span>
                </p>
            @endif
        </div>

        {{-- Carrossel --}}
        <div class="relative mt-8 sm:mt-10 lg:mt-0">
            <div id="depo-vp"
                 class="depo-vp overflow-hidden
                        lg:absolute lg:left-[320px] lg:top-[249px] lg:w-[1280px] lg:h-[520px]"
                 style="touch-action: pan-y;">
                <ul id="depo-track"
                    class="relative flex items-center gap-4 sm:gap-6 py-1 will-change-transform
                           lg:py-0 lg:gap-[40px] lg:h-full lg:will-change-transform lg:transition-transform lg:duration-700 lg:ease-out">
                    @foreach ($depoimentos as $i => $d)
                        <li class="depo-item shrink-0 w-[min(78vw,320px)] sm:w-[340px] lg:w-[400px]" data-i="{{ $i }}">
                            @if (!empty($d['review']))
                                <figure class="depo-chat-bg relative flex flex-col overflow-hidden rounded-2xl border border-[#1f2a30] min-h-[200px] max-h-[460px] lg:max-h-[500px]">
                                    <figcaption class="flex items-center gap-3 h-[57px] px-4 bg-[#1b252d]">
                                        <span class="flex items-center justify-center w-8 h-8 rounded-full bg-[#3a4650] font-poppins font-bold text-xs text-white">{{ mb_strtoupper(mb_substr($d['review']->author_name, 0, 1)) }}</span>
                                        <span class="min-w-0 truncate font-poppins font-semibold text-sm text-white">{{ $d['review']->author_name }}</span>
                                        <span class="ml-auto shrink-0 text-xs text-[#fbbf24]" aria-label="Nota {{ $d['review']->rating }} de 5">{{ str_repeat('★', $d['review']->rating) }}</span>
                                    </figcaption>
                                    {{-- Conversa na ordem do painel; o que passar da altura do cartão some num degradê no fim --}}
                                    <div class="relative min-h-0 flex flex-col gap-2.5 p-4 overflow-hidden">
                                        @foreach ($d['review']->messages ?? [] as $mi => $message)
                                            @php $fromDavi = ($message['from'] ?? '') === \App\Domain\Marketing\Models\Review::FROM_DAVI; @endphp
                                            @if (($message['type'] ?? '') === \App\Domain\Marketing\Models\Review::TYPE_PHOTO)
                                                <img src="{{ route('site.reviews.photo', [$d['review'], $mi]) }}" alt="Foto enviada na conversa{{ $fromDavi ? ' pelo Davi' : ' pelo aluno' }}"
                                                     class="{{ $fromDavi ? 'self-end' : 'self-start' }} w-[64%] h-auto max-h-[220px] object-cover rounded-[10px] select-none pointer-events-none"
                                                     draggable="false" loading="lazy" decoding="async">
                                            @else
                                                <p class="{{ $fromDavi ? 'self-end bg-[#065f46] text-white' : 'self-start bg-[#1c2a33] text-white/90' }} max-w-[85%] rounded-[10px] px-3 py-2 font-body text-sm leading-relaxed whitespace-pre-line">{{ $message['text'] ?? '' }}</p>
                                            @endif
                                        @endforeach
                                        <span aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-5 bg-gradient-to-t from-[#0b1218] to-transparent"></span>
                                    </div>
                                </figure>
                            @elseif (!empty($d['image']))
                                <img src="{{ asset($d['image']) }}" alt="{{ $d['alt'] ?: 'Mensagem de aluno da TEAM DXavier' }}"
                                     class="block w-full h-auto rounded-2xl border border-white/10 select-none" draggable="false" loading="lazy">
                            @else
                                <div class="depo-chat-bg relative overflow-hidden rounded-2xl border border-[#1f2a30] h-[430px] sm:h-[460px] lg:h-[var(--h)]" style="--h: {{ $d['h'] }}px">
                                    <div class="flex items-center gap-3 h-[57px] px-4 bg-[#1b252d]">
                                        <span class="w-8 h-8 rounded-full bg-[#3a4650]"></span>
                                        <span class="h-[10px] w-[120px] rounded-full bg-[#3a4650]"></span>
                                    </div>
                                    <div class="flex flex-col gap-3 p-4">
                                        @foreach ($d['msgs'] as $m)
                                            @if ($m === 'foto')
                                                <div class="mx-auto w-[64%] aspect-[256/190] rounded-[10px] bg-[#303030] flex flex-col items-center justify-center text-center font-body text-[10px] lg:text-xs leading-[18px] text-white/55">
                                                    <span class="uppercase">Foto de evolução</span><span>rosto desfocado</span>
                                                </div>
                                            @else
                                                <div class="rounded-[10px] px-3 py-2 flex flex-col gap-[6px] {{ $m[0] === 'in' ? 'self-start w-[69%] bg-[#1c2a33]' : 'self-end w-[44%] bg-[#065f46]' }}">
                                                    @for ($l = 0; $l < $m[1]; $l++)
                                                        <span class="h-[5px] rounded-full {{ $m[0] === 'in' ? 'bg-[#4a5760]' : 'bg-[#34d399]/70' }} {{ $l === $m[1] - 1 && $m[1] > 1 ? 'w-3/5' : 'w-full' }}"></span>
                                                    @endfor
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                    <p class="absolute inset-x-0 bottom-3 text-center font-poppins font-bold text-[10px] tracking-[0.1em] text-davi-red uppercase">
                                        Print real · aguardando autorização
                                    </p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Setas (desktop) --}}
            <button type="button" id="depo-prev" aria-label="Depoimentos anteriores"
                    class="depo-arrow hidden lg:flex absolute left-[216px] top-[480px] w-14 h-14 items-center justify-center">
                <svg viewBox="0 0 28 44" class="w-[26px] h-10" aria-hidden="true"><path d="M22 4 L6 22 L22 40"/></svg>
            </button>
            <button type="button" id="depo-next" aria-label="Próximos depoimentos"
                    class="depo-arrow hidden lg:flex absolute left-[1648px] top-[480px] w-14 h-14 items-center justify-center">
                <svg viewBox="0 0 28 44" class="w-[26px] h-10" aria-hidden="true"><path d="M6 4 L22 22 L6 40"/></svg>
            </button>
        </div>

        {{-- Navegação tablet/mobile: seta · contador · seta --}}
        <div class="mt-6 flex items-center justify-center gap-6 lg:hidden">
            <button type="button" id="depo-mprev" aria-label="Depoimento anterior"
                    class="depo-arrow flex w-11 h-11 items-center justify-center rounded-full border border-white/15">
                <svg viewBox="0 0 28 44" class="w-[14px] h-[22px]" aria-hidden="true"><path d="M22 4 L6 22 L22 40"/></svg>
            </button>
            <p class="min-w-[72px] text-center font-poppins font-semibold text-sm tracking-[0.12em] text-white/50" aria-live="polite">
                <span id="depo-count" class="text-white">01</span> / {{ str_pad($total, 2, '0', STR_PAD_LEFT) }}
            </p>
            <button type="button" id="depo-mnext" aria-label="Próximo depoimento"
                    class="depo-arrow flex w-11 h-11 items-center justify-center rounded-full border border-white/15">
                <svg viewBox="0 0 28 44" class="w-[14px] h-[22px]" aria-hidden="true"><path d="M6 4 L22 22 L6 40"/></svg>
            </button>
        </div>

        {{-- Bolinhas (desktop) --}}
        <div id="depo-dots" class="hidden lg:flex absolute inset-x-0 top-[808px] justify-center gap-4">
            @for ($p = 0; $p < $paginas; $p++)
                <button type="button" data-p="{{ $p }}" aria-label="Página {{ $p + 1 }}"
                        class="depo-dot w-[13px] h-[13px] rounded-full bg-[#555] transition-colors"></button>
            @endfor
        </div>

        {{-- CTA --}}
        {{-- Botão mais largo que o Figma (330 → 420 no desktop) para caber "TEAM DXavier" numa linha; continua centralizado (750 + 420/2 = 960) --}}
        <div class="mt-8 sm:mt-10 px-6 flex justify-center lg:mt-0 lg:px-0 lg:absolute lg:left-[750px] lg:top-[859px]">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
               class="btn-primary w-full max-w-[400px] h-14 lg:w-[420px] lg:h-[68px] px-0 py-0 text-sm sm:text-base lg:text-lg">
                Quero fazer parte da TEAM DXavier <span class="ml-2" aria-hidden="true">→</span>
            </a>
        </div>

        {{-- Linha vermelha esmaecida na base (separa de Motivação) — todas as telas --}}
        <div aria-hidden="true" class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[85%] max-w-[800px] h-px bg-gradient-to-r from-transparent via-davi-red to-transparent
                                       lg:translate-x-0 lg:left-[560px] lg:w-[800px] lg:max-w-none"></div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('depo-stage');
            var vp = document.getElementById('depo-vp');
            var track = document.getElementById('depo-track');
            if (!stage || !vp || !track) return;

            var mq = window.matchMedia('(min-width: 1024px)');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var PAGE = 1320;                       // desktop: 3 cards de 400px + 3 espaços de 40px
            var total = {{ $paginas }}, page = 0, z = 1, timer = null, hover = false;
            var items = [].slice.call(track.querySelectorAll('.depo-item'));
            var dots = [].slice.call(document.querySelectorAll('.depo-dot'));
            var count = document.getElementById('depo-count');
            var cur = 0;                           // tablet/mobile: card atual

            function pad(n) { return (n < 10 ? '0' : '') + n; }

            /* ---------- desktop ---------- */
            function fit() {
                if (!mq.matches) { stage.style.zoom = ''; z = 1; place(false); return; }
                track.style.transition = '';
                z = Math.min(1, document.documentElement.clientWidth / 1920, window.innerHeight / 980);
                stage.style.zoom = z.toFixed(4);
                go(page, true);
            }
            function go(p, instant) {
                page = (p + total) % total;
                if (mq.matches) {
                    if (instant) track.style.transition = 'none';
                    track.style.transform = 'translateX(' + (-page * PAGE) + 'px)';
                    if (instant) { void track.offsetWidth; track.style.transition = ''; }
                }
                dots.forEach(function (d, i) { d.style.background = i === page ? '#E10600' : '#555'; });
            }
            function restart() {
                clearInterval(timer);
                if (reduce) return;
                if (mq.matches) timer = setInterval(function () { if (!hover) go(page + 1); }, 6000);
                else timer = setInterval(function () { if (visible && !dragging) step(1); }, 3500);
            }
            document.getElementById('depo-prev').addEventListener('click', function () { go(page - 1); restart(); });
            document.getElementById('depo-next').addEventListener('click', function () { go(page + 1); restart(); });
            dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.p); restart(); }); });
            vp.addEventListener('mouseenter', function () { hover = true; });
            vp.addEventListener('mouseleave', function () { hover = false; });

            // arrastar (desktop)
            var sx = null;
            vp.addEventListener('pointerdown', function (e) { if (mq.matches) sx = e.clientX; });
            window.addEventListener('pointerup', function (e) {
                if (sx === null) return;
                var dx = e.clientX - sx; sx = null;
                if (Math.abs(dx) > 60 * z) { go(page + (dx < 0 ? 1 : -1)); restart(); }
            });

            /* ---------- tablet / mobile: carrossel infinito ----------
               Clones dos últimos cards vão antes do 1º e dos primeiros depois do último,
               assim já no início há cards dos dois lados. Ao parar num clone, salta
               (sem animação) para o card real equivalente. */
            var CLONES = Math.min(3, items.length), n = items.length;
            function makeClone(it) {
                var c = it.cloneNode(true);
                c.classList.add('lg:hidden');
                c.setAttribute('aria-hidden', 'true');
                c.removeAttribute('data-i');
                return c;
            }
            for (var k = 0; k < CLONES; k++) {
                track.insertBefore(makeClone(items[n - 1 - k]), track.firstChild);
                track.appendChild(makeClone(items[k]));
            }
            var slides = [].slice.call(track.querySelectorAll('.depo-item'));
            var pos = CLONES;                      // posição no DOM (inclui clones); começa no 1º card real
            var visible = true, dragging = false, dragX = 0, startX = 0, startY = 0, axis = null;

            function offsetFor(i) {
                var it = slides[i];
                return vp.clientWidth / 2 - (it.offsetLeft + it.offsetWidth / 2);
            }
            function place(animate) {
                if (mq.matches) return;
                track.style.transition = animate && !reduce ? 'transform .6s cubic-bezier(.22,.61,.36,1)' : 'none';
                track.style.transform = 'translate3d(' + (offsetFor(pos) + dragX) + 'px,0,0)';
                var real = ((pos - CLONES) % n + n) % n;
                slides.forEach(function (s, i) { s.classList.toggle('is-active', i === pos); });
                if (count) count.textContent = pad(real + 1);
            }
            function normalize() {                 // sai de um clone para o card real, sem animação
                if (pos < CLONES) pos += n;
                else if (pos >= CLONES + n) pos -= n;
                else return;
                place(false);
                void track.offsetWidth;
            }
            function step(d) { normalize(); pos += d; place(true); }
            track.addEventListener('transitionend', function (e) {
                if (e.target === track && !mq.matches) normalize();
            });

            document.getElementById('depo-mprev').addEventListener('click', function () { step(-1); restart(); });
            document.getElementById('depo-mnext').addEventListener('click', function () { step(1); restart(); });

            // deslizar com o dedo (o cartão acompanha o dedo)
            vp.addEventListener('pointerdown', function (e) {
                if (mq.matches || e.pointerType === 'mouse' && e.button !== 0) return;
                normalize();
                dragging = true; axis = null; dragX = 0;
                startX = e.clientX; startY = e.clientY;
            });
            vp.addEventListener('pointermove', function (e) {
                if (!dragging) return;
                var dx = e.clientX - startX, dy = e.clientY - startY;
                if (axis === null && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) axis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
                if (axis !== 'x') return;
                dragX = dx;
                place(false);
            });
            function endDrag() {
                if (!dragging) return;
                dragging = false;
                var dx = dragX; dragX = 0;
                var lim = Math.min(60, slides[pos].offsetWidth * 0.2);
                if (axis === 'x' && Math.abs(dx) > lim) pos += dx < 0 ? 1 : -1;
                place(true);
                restart();
            }
            vp.addEventListener('pointerup', endDrag);
            vp.addEventListener('pointercancel', endDrag);
            vp.addEventListener('pointerleave', endDrag);

            // só gira quando a seção está na tela e a aba está aberta
            if ('IntersectionObserver' in window) {
                new IntersectionObserver(function (en) { visible = en[0].isIntersecting && !document.hidden; }, { threshold: 0.25 }).observe(vp);
            }
            document.addEventListener('visibilitychange', function () { visible = !document.hidden; });

            go(0, true); fit(); restart();
            window.addEventListener('resize', fit);
            if (mq.addEventListener) mq.addEventListener('change', function () { fit(); restart(); });
        })();
    </script>
</section>
