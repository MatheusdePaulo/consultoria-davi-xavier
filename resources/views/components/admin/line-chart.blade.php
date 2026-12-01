{{-- Gráfico de linha em SVG puro (sem biblioteca). $series = ['2026-04-01' => 3, ...] --}}
@props(['series', 'label', 'money' => false])

@php
    $values = array_values($series);
    $dates = array_keys($series);
    $count = max(count($values), 2);
    $max = max(1, ...$values);
    $width = 600;
    $height = 160;
    $padTop = 12;
    $points = [];
    foreach ($values as $i => $value) {
        $x = round($i * $width / ($count - 1), 1);
        $y = round($padTop + ($height - $padTop) * (1 - $value / $max), 1);
        $points[] = "{$x},{$y}";
    }
    $total = array_sum($values);
    $format = fn (int $v): string => $money ? \App\Domain\Core\Support\Money::format($v) : number_format($v, 0, ',', '.');
@endphp

<figure {{ $attributes }}>
    <svg viewBox="0 0 {{ $width }} {{ $height + 4 }}" class="w-full h-40" preserveAspectRatio="none" role="img"
         aria-label="{{ $label }} por dia: total {{ $format($total) }}, maior dia {{ $format($max === 1 && $total === 0 ? 0 : $max) }}">
        @foreach ([0.25, 0.5, 0.75] as $line)
            <line x1="0" x2="{{ $width }}" y1="{{ $padTop + ($height - $padTop) * $line }}" y2="{{ $padTop + ($height - $padTop) * $line }}" stroke="rgba(255,255,255,.06)" stroke-width="1" vector-effect="non-scaling-stroke"/>
        @endforeach
        <polygon points="0,{{ $height }} {{ implode(' ', $points) }} {{ $width }},{{ $height }}" fill="rgba(225,6,0,.15)"/>
        <polyline points="{{ implode(' ', $points) }}" fill="none" stroke="#E10600" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
    </svg>
    <figcaption class="mt-1 flex justify-between text-[11px] text-davi-silver">
        <span>{{ \Carbon\Carbon::parse($dates[0])->format('d/m') }}</span>
        <span>Maior dia: {{ $format($total === 0 ? 0 : $max) }}</span>
        <span>{{ \Carbon\Carbon::parse(end($dates))->format('d/m') }}</span>
    </figcaption>
</figure>
