{{-- =====================================================================
     FOOTER — Landing (desktop 1920×328 / mobile provisório)
     Links de Informações → páginas legais (Fase 7).
     ===================================================================== --}}
@php
    $whatsappUrl  = $whatsappUrl ?? '#';
    $instagramUrl = $instagramUrl ?? 'https://www.instagram.com/davixavier.consultoria';
@endphp

<footer id="contato" class="relative bg-[#1e1e1e] overflow-hidden lg:flex lg:justify-center">
    <div id="foot-stage" class="lp-stage relative w-full px-6 pt-14 pb-5 lg:p-0 lg:w-[1920px] lg:h-[328px] lg:shrink-0">

        {{-- Tablet: grade 2×2 (Marca | Contato / Informações | Fale com o Davi), centralizada --}}
        <div class="sm:grid sm:grid-cols-2 sm:gap-x-12 sm:gap-y-10 sm:max-w-[720px] sm:mx-auto
                    lg:block lg:max-w-none lg:mx-0 lg:absolute lg:left-[195px] lg:top-0 lg:w-[1530px] lg:h-full">

            {{-- Marca --}}
            <div class="lg:absolute lg:left-0 lg:top-[58px]">
                <p class="font-poppins font-semibold text-[9px] lg:text-[10px] tracking-[0.35em] text-davi-silver uppercase">Team</p>
                <p class="font-title-anton uppercase text-white text-[34px] lg:text-[42px] leading-none mt-1">DXavier</p>
                <p class="mt-3 max-w-[300px] font-body text-sm leading-6 text-davi-text">Acompanhamento individual com foco em evolução física e consistência.</p>
                <p class="mt-[18px] font-body text-[13px] text-davi-silver">Davi Xavier · Pindoretama – CE</p>
            </div>

            {{-- Contato --}}
            <nav aria-label="Contato" class="mt-10 sm:mt-0 lg:mt-0 lg:absolute lg:left-[578px] lg:top-[62px]">
                <p class="flex items-center gap-3 font-poppins font-medium text-[11px] tracking-[0.2em] text-davi-silver uppercase">
                    <span aria-hidden="true" class="block w-[22px] h-px bg-davi-red"></span>Contato
                </p>
                <ul class="mt-[27px] space-y-[14px] font-body text-sm text-davi-text">
                    <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="foot-link font-semibold text-white">WhatsApp <span class="text-davi-red" aria-hidden="true">→</span></a></li>
                    <li><a href="{{ $instagramUrl }}" target="_blank" rel="noopener" class="foot-link"><span class="font-semibold text-white">Instagram</span> @davixavier.consultoria</a></li>
                    <li class="text-davi-silver">Online e presencial · Cascavel e região</li>
                </ul>
            </nav>

            {{-- Informações --}}
            <nav aria-label="Informações" class="mt-10 sm:mt-0 lg:mt-0 lg:absolute lg:left-[1015px] lg:top-[62px]">
                <p class="flex items-center gap-3 font-poppins font-medium text-[11px] tracking-[0.2em] text-davi-silver uppercase">
                    <span aria-hidden="true" class="block w-[22px] h-px bg-davi-red"></span>Informações
                </p>
                <ul class="mt-[27px] space-y-[14px] font-body text-sm text-davi-text">
                    <li><a href="{{ route('privacy') }}" class="foot-link">Política de privacidade</a></li>
                    <li><a href="{{ route('privacy.request') }}" class="foot-link">Exclusão de dados (LGPD)</a></li>
                    <li><a href="{{ route('terms') }}" class="foot-link">Termos de uso</a></li>
                </ul>
            </nav>

            {{-- Fale com o Davi (só tablet: completa a grade 2×2) --}}
            <div class="hidden sm:block lg:hidden">
                <p class="flex items-center gap-3 font-poppins font-medium text-[11px] tracking-[0.2em] text-davi-silver uppercase">
                    <span aria-hidden="true" class="block w-[22px] h-px bg-davi-red"></span>Fale com o Davi
                </p>
                <p class="mt-[27px] font-body text-sm leading-6 text-davi-text">Tire suas dúvidas e comece o seu acompanhamento.</p>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                   class="btn-primary mt-4 w-full max-w-[280px] h-12 px-0 py-0 text-sm">
                    Chamar no WhatsApp <span class="ml-2" aria-hidden="true">→</span>
                </a>
            </div>

            {{-- Linha + rodapé (#foot-credits: quando aparece na tela, o chat flutuante some para não cobrir o crédito) --}}
            <div id="foot-credits" class="sm:col-span-2 mt-10 sm:mt-0 pt-5 border-t border-white/10 flex flex-col gap-3 items-center text-center font-body text-xs
                        lg:mt-0 lg:pt-0 lg:absolute lg:left-0 lg:top-[256px] lg:w-full lg:h-[72px] lg:flex-row lg:justify-between lg:items-center lg:text-left lg:gap-0">
                <p class="text-davi-silver/80 lg:absolute lg:left-0 lg:top-[25px]">© {{ date('Y') }} Team DXavier. Todos os direitos reservados.</p>
                <p class="font-poppins font-bold text-[11px] tracking-[0.12em] text-davi-red uppercase lg:absolute lg:inset-x-0 lg:top-[25px] lg:text-center">Cada pessoa evolui no seu tempo</p>
                <p class="text-davi-silver/80 lg:absolute lg:right-0 lg:top-[25px]">Site por <a href="https://matheusdepaulo.com" target="_blank" rel="noopener" class="foot-link font-semibold text-white">Studio Matheus de Paulo</a></p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('foot-stage');
            if (!stage) return;
            function fit() {
                if (window.innerWidth < 1024) { stage.style.zoom = ''; return; }
                stage.style.zoom = Math.min(1, document.documentElement.clientWidth / 1920).toFixed(4);
            }
            fit();
            window.addEventListener('resize', fit);
        })();
    </script>
</footer>
