{{-- Barras por semana em HTML/CSS. $bars = [['label' => 'Sem. 1', 'value' => 3], ...] --}}
@props(['bars', 'money' => false])

@php
    $max = max(1, ...array_column($bars, 'value'));
    $format = fn (int $v): string => $money ? \App\Domain\Core\Support\Money::format($v) : number_format($v, 0, ',', '.');
@endphp

<div {{ $attributes->class('flex h-44 items-end gap-2 sm:gap-3') }}>
    @foreach ($bars as $bar)
        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
            <span class="text-xs font-semibold text-white">{{ $format($bar['value']) }}</span>
            <div class="w-full max-w-[56px] rounded-t-md bg-gradient-to-t from-davi-red-dark to-davi-red" style="height: {{ max(2, round($bar['value'] / $max * 100)) }}%"
                 role="img" aria-label="{{ $bar['label'] }}: {{ $format($bar['value']) }}"></div>
            <span class="text-[11px] text-davi-silver whitespace-nowrap">{{ $bar['label'] }}</span>
        </div>
    @endforeach
</div>
