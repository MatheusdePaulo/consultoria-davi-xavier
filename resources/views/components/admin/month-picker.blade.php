{{-- Seletor de mês: ← mês → (mantém os outros filtros da URL) --}}
@props(['month', 'route'])

<form method="GET" action="{{ route($route) }}" class="flex items-center gap-1.5">
    <a href="{{ route($route, ['mes' => $month->subMonthNoOverflow()->format('Y-m')]) }}" class="adm-btn-ghost !h-10 !w-10 !px-0" aria-label="Mês anterior">←</a>
    <label class="sr-only" for="f-mes">Mês</label>
    <input id="f-mes" type="month" name="mes" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()"
           class="adm-input !h-10 !w-[150px] !px-3 text-sm [color-scheme:dark]">
    <a href="{{ route($route, ['mes' => $month->addMonthNoOverflow()->format('Y-m')]) }}" class="adm-btn-ghost !h-10 !w-10 !px-0" aria-label="Próximo mês">→</a>
</form>
