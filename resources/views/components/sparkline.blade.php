@props([
    'data' => [],
    'color' => '#059669',
    'unit' => '',
    'height' => 65,
])

@php
    $points = array_values($data ?? []);
    $hasEnough = count($points) >= 2;
    if ($hasEnough) {
        $values = array_map(fn ($p) => (float) $p['value'], $points);
        $min = min($values);
        $max = max($values);
        $range = $max - $min ?: 1;
        $width = 280;
        $paddingY = 8;
        $usableHeight = $height - $paddingY * 2;
        $count = count($points);
        $coords = [];
        foreach ($points as $i => $p) {
            $x = $count > 1 ? ($i / ($count - 1)) * $width : 0;
            $y = $height - $paddingY - (((float) $p['value'] - $min) / $range) * $usableHeight;
            $coords[] = ['x' => round($x, 2), 'y' => round($y, 2), 'label' => $p['label'], 'value' => (float) $p['value']];
        }
        $pathD = '';
        foreach ($coords as $i => $c) {
            $pathD .= ($i === 0 ? 'M ' : ' L ').$c['x'].' '.$c['y'];
        }
        $areaD = $pathD.' L '.$width.' '.$height.' L 0 '.$height.' Z';
        $gradId = 'grad-'.preg_replace('/[^a-zA-Z0-9]/', '', $color).'-'.uniqid();
    }
@endphp

@if (! $hasEnough)
    <div class="flex items-center justify-center text-xs text-slate-600 bg-slate-50 rounded-xl" style="height: {{ $height }}px">
        Data tidak mencukupi untuk grafik
    </div>
@else
    <div class="relative w-full overflow-hidden select-none" style="height: {{ $height }}px">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-full h-full overflow-visible" preserveAspectRatio="none">
            <defs>
                <linearGradient id="{{ $gradId }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="{{ $color }}" stop-opacity="0.25" />
                    <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0.0" />
                </linearGradient>
            </defs>
            <path d="{{ $areaD }}" fill="url(#{{ $gradId }})" />
            <path d="{{ $pathD }}" fill="none" stroke="{{ $color }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
            @foreach ($coords as $c)
                <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="2.5" fill="{{ $color }}" stroke="{{ $color }}" stroke-width="1">
                    <title>{{ $c['label'] }}: {{ format_number($c['value'], 2) }} {{ $unit }}</title>
                </circle>
            @endforeach
        </svg>
    </div>
@endif
