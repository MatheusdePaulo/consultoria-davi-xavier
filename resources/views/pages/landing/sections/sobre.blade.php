{{-- =====================================================================
     SOBRE — "Quem está por trás" (desktop 1920×840 / mobile provisório)
     Imagem: public/images/Davi-sobre.png (960×820, já editada com o degradê).
     O nome do arquivo precisa ser IDÊNTICO ao do código (Hostinger/Linux diferencia maiúscula de minúscula).
     O link do WhatsApp vem de $whatsappUrl (defina uma vez no index.blade.php).
     ===================================================================== --}}
@php $whatsappUrl = $whatsappUrl ?? '#'; @endphp

<section id="sobre" class="relative bg-davi-black overflow-hidden lg:flex lg:justify-center">
    <div id="sobre-stage" class="lp-stage relative w-full lg:w-[1920px] lg:h-[840px] lg:shrink-0">

        {{-- Foto do Davi (degradê lateral já embutido na imagem; a parte de baixo some no preto pelo .sobre-foto) --}}
        <img src="{{ asset('images/Davi-sobre.png') }}" alt="Davi Xavier trabalhando no notebook"
             class="sobre-foto block w-full h-auto max-h-[520px] object-cover object-top
                    sm:mt-10 sm:mx-auto sm:max-w-[640px] sm:max-h-[460px] sm:object-[center_70%]
                    lg:mt-0 lg:mx-0 lg:max-w-none lg:object-top lg:max-h-none lg:absolute lg:left-0 lg:top-0 lg:w-[960px] lg:h-[820px]"
             loading="lazy">

        {{-- Texto --}}
        <div class="relative px-6 pt-2 pb-14 sm:pt-12 sm:text-center lg:text-left sm:max-w-[688px] sm:mx-auto
                    lg:p-0 lg:mx-0 lg:max-w-none lg:absolute lg:left-[1043px] lg:top-0 lg:w-[640px] lg:h-full">

            <p class="flex items-center gap-2 sm:justify-center lg:justify-start font-poppins font-semibold text-sm tracking-[0.14em] text-davi-red uppercase mb-3
                      lg:absolute lg:left-0 lg:top-[125px] lg:mb-0 lg:gap-[8px] lg:text-[30px] lg:leading-[36px] lg:tracking-[0.12em]">
                <span aria-hidden="true" class="block w-6 h-[2px] bg-davi-red lg:w-10"></span>
                Quem está por trás
            </p>

            <h2 class="font-title-anton uppercase text-white text-[30px] sm:text-5xl leading-[1.1] mb-6
                       lg:absolute lg:left-0 lg:top-[167px] lg:mb-0 lg:text-[72px] lg:leading-[81px] lg:whitespace-nowrap">
                Eu vou acompanhar<br>
                <span class="text-davi-red">a sua evolução.</span>
            </h2>

            <div class="font-body text-base leading-relaxed text-white space-y-4
                        lg:absolute lg:left-0 lg:top-[357px] lg:w-[640px] lg:space-y-[20px] lg:text-[18px] lg:leading-[27.4px]">
                <p>
                    Prazer, eu sou o <strong class="font-bold">Davi Xavier</strong>, fundador da TEAM DXavier. A disciplina e a constância sempre fizeram parte da minha história.
                </p>
                <p>
                    Comecei a trabalhar muito jovem, ajudando meu pai na roça enquanto estudava. Sonhava em fazer parte da PMCE e, com disciplina, realizei esse sonho: sou policial militar. Em 2019, comecei a me exercitar e adotei um estilo de vida mais saudável, que transformou minha relação com a saúde e com a rotina.
                </p>
                <p>
                    Hoje, minha missão é ajudar outras pessoas a construírem sua própria jornada de evolução, com disciplina, proximidade e acompanhamento individual.
                </p>
            </div>

            <div class="mt-8 sm:flex sm:justify-center lg:block lg:mt-0 lg:absolute lg:left-0 lg:top-[689px]">
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                   class="btn-primary text-black w-full max-w-[360px] h-14 lg:w-[360px] lg:h-[72px] px-0 py-0 text-base lg:text-lg">
                    Chamar o Davi no WhatsApp <span class="ml-2" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var stage = document.getElementById('sobre-stage');
            if (!stage) return;
            function fit() {
                if (window.innerWidth < 1024) { stage.style.zoom = ''; return; }
                stage.style.zoom = Math.min(1, document.documentElement.clientWidth / 1920).toFixed(4);
            }
            fit();
            window.addEventListener('resize', fit);
        })();
    </script>
</section>
