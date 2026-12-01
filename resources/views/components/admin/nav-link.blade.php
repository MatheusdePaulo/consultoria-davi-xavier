{{-- Item do menu lateral. Sem "href" = módulo ainda não entregue (mostra a fase). --}}
@props(['href' => null, 'active' => false, 'soon' => null])

@if ($href)
    <a href="{{ $href }}" @class(['adm-nav-link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>
        {{ $slot }}
    </a>
@else
    <span class="adm-nav-link is-soon" title="Disponível na {{ $soon }}">
        {{ $slot }}
        <span class="ml-auto text-[10px] font-semibold uppercase tracking-wider text-davi-silver">{{ $soon }}</span>
    </span>
@endif
