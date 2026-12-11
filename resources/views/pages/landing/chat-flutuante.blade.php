{{-- =====================================================================
     CHAT FLUTUANTE — botão redondo fixo no canto inferior direito,
     com o mini Xavier dentro. Leva para o chat de DÚVIDAS (IA do Davi, sem classificação de lead).
     Pulsa o tempo todo e mostra um balão de "dúvidas" + selo "?".
     O balão de texto some quando o fim do rodapé (#foot-credits, "Site por…") aparece na tela e volta ao subir; o botão redondo fica sempre.
     PAINEL: o clique abre o chat de dúvidas num painel no canto (iframe de /chat/duvidas?embed=1, carregado só
     na 1ª abertura), sem cobrir o site. Com o chat aberto o botão some (o painel fica no lugar dele). Fecha no X do chat, clicando fora ou no Esc.
     Sem JavaScript, o link abre a página do chat normalmente.
     ===================================================================== --}}
<div id="chat-panel" role="dialog" aria-label="Chat de dúvidas com a IA do Davi" aria-hidden="true"
     class="chat-panel fixed z-50 right-4 bottom-4 w-[min(380px,calc(100vw-32px))] h-[min(600px,calc(100dvh-32px))]
            lg:right-8 lg:bottom-8 lg:w-[400px] lg:h-[min(640px,calc(100dvh-64px))]
            overflow-hidden rounded-[20px] border-[3px] border-davi-red-dark bg-[#070707] shadow-[0_20px_60px_rgba(0,0,0,.7)]">
    <iframe id="chat-panel-frame" title="Chat de dúvidas com a IA do Davi" data-src="{{ route('chatbot.duvidas', ['embed' => 1]) }}"
            class="block w-full h-full border-0"></iframe>
</div>

<a id="chat-fab" href="{{ route('chatbot.duvidas') }}" aria-label="Ficou com dúvida? Converse com a IA do Davi"
   aria-controls="chat-panel" aria-expanded="false"
   class="chat-fab chat-fab-off group fixed z-50 pointer-events-none right-4 bottom-4 lg:right-8 lg:bottom-8 flex items-center gap-3">

    {{-- Balão de dúvida: só aparece depois que a pessoa passou pela seção Serviços (antes disso ainda não viu o site) e some no fim do rodapé --}}
    <span class="chat-fab-bubble-wrap block pointer-events-auto">
    <span class="chat-fab-bubble relative block pointer-events-none whitespace-nowrap rounded-2xl rounded-br-sm bg-white
                 px-3 py-2 lg:px-4 lg:py-[10px] shadow-lg font-poppins text-black leading-tight">
        <span class="block font-bold text-xs lg:text-sm">Ficou com dúvida?</span>
        <span class="block text-[11px] lg:text-[13px] text-black/70">Pergunte para a IA do Davi</span>
    </span>
    </span>

    {{-- Círculo com o mascote --}}
    <span class="relative block w-16 h-16 lg:w-20 lg:h-20 shrink-0 pointer-events-auto">
        {{-- Ondas pulsando em volta --}}
        <span aria-hidden="true" class="chat-fab-wave absolute inset-0 rounded-full border-2 border-davi-red"></span>
        <span aria-hidden="true" class="chat-fab-wave absolute inset-0 rounded-full border-2 border-davi-red" style="animation-delay:1s"></span>

        <span class="chat-fab-circle relative block w-full h-full rounded-full overflow-hidden bg-[#111111] border-2 border-davi-red
                     transition-transform duration-300 group-hover:scale-110">
            <img src="{{ asset('images/mini-xavier.webp') }}" alt=""
                 class="w-full h-full object-cover object-top" loading="lazy">
        </span>

        {{-- Selo "?" --}}
        <span aria-hidden="true" class="chat-fab-badge absolute -top-1 -right-1 flex items-center justify-center
                     w-6 h-6 lg:w-7 lg:h-7 rounded-full bg-davi-red border-2 border-black
                     font-poppins font-bold text-white text-sm lg:text-base leading-none">?</span>
    </span>
</a>

<script>
    (function () {
        var fab = document.getElementById('chat-fab');
        var panel = document.getElementById('chat-panel');
        var frame = document.getElementById('chat-panel-frame');
        if (!fab) return;

        // balão de texto: aparece quando o fim da seção Serviços entra na tela; some de novo no fim do rodapé
        var servicos = document.getElementById('servicos');
        var credits = document.getElementById('foot-credits');
        function updateBubble() {
            var vh = window.innerHeight;
            var passouServicos = !servicos || servicos.getBoundingClientRect().bottom <= vh;
            var noRodape = credits && credits.getBoundingClientRect().top < vh;
            fab.classList.toggle('chat-fab-off', !passouServicos || !!noRodape);
        }
        updateBubble();
        window.addEventListener('scroll', updateBubble, { passive: true });
        window.addEventListener('resize', updateBubble);

        if (!panel || !frame) return;
        function setOpen(open) {
            if (open && !frame.src) frame.src = frame.dataset.src;       // carrega o chat só na 1ª vez
            panel.classList.toggle('is-open', open);
            panel.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (!open && panel.contains(document.activeElement) || !open && document.activeElement === frame) fab.focus();
            fab.setAttribute('aria-expanded', open ? 'true' : 'false');
            fab.classList.toggle('chat-fab-open', open);                  // o botão some enquanto o chat está aberto
        }
        function isOpen() { return panel.classList.contains('is-open'); }

        fab.addEventListener('click', function (e) { e.preventDefault(); setOpen(!isOpen()); });
        // clique fora do painel (e fora do botão) fecha — cliques dentro do chat ficam no iframe e não chegam aqui
        document.addEventListener('click', function (e) {
            if (isOpen() && !panel.contains(e.target) && !fab.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isOpen()) setOpen(false); });
        // X do chat (dentro do iframe)
        window.addEventListener('message', function (e) {
            if (e.origin === window.location.origin && e.data === 'mx-close') setOpen(false);
        });
    })();
</script>
