@props([
    'value' => null,
    'polarity' => 'positive',
    'periodLabel' => 'YoY',
    'size' => 'md',
])

@php
    $sizeClasses = [
        'sm' => 'text-[10px] px-1.5 py-0.5',
        'md' => 'text-xs px-2 py-0.5',
        'lg' => 'text-sm px-2.5 py-1',
    ][$size] ?? 'text-xs px-2 py-0.5';
@endphp

@if ($value === null || $value === '' || ! is_numeric($value))
    <span class="inline-flex items-center gap-1 font-semibold tabular-nums text-slate-400 bg-slate-100 rounded-md px-2 py-0.5 text-xs {{ $sizeClasses }}">
        <i data-lucide="minus" class="w-3 h-3"></i>
        <span>0.0%</span>
    </span>
@else
    @php
        $num = (float) $value;
        $isZero = abs($num) < 0.001;
        $isPositiveNumber = $num > 0;
        $isGood = $isPositiveNumber;
        if ($polarity === 'negative') {
            $isGood = ! $isPositiveNumber;
        }
        if ($isZero) {
            $colorClasses = 'bg-slate-100 text-slate-700 border-slate-200';
            $icon = 'minus';
        } elseif ($isGood) {
            $colorClasses = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            $icon = $isPositiveNumber ? 'trending-up' : 'trending-down';
        } else {
            $colorClasses = 'bg-rose-50 text-rose-800 border-rose-200';
            $icon = $isPositiveNumber ? 'trending-up' : 'trending-down';
        }
        $sign = $num > 0 ? '+' : '';
        $formattedVal = $sign.format_number($num, 2).'%';
        $title = $periodLabel.': '.$formattedVal.' ('.($isGood ? 'Membaik' : 'Perlu Perhatian').')';
    @endphp
    <span class="inline-flex items-center gap-1 font-semibold tabular-nums rounded-lg border shadow-xs transition-colors {{ $colorClasses }} {{ $sizeClasses }}" title="{{ $title }}">
        <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 shrink-0"></i>
        <span>{{ $formattedVal }}</span>
        @if ($periodLabel)
            <span class="font-sans font-medium text-[10px]">{{ $periodLabel }}</span>
        @endif
    </span>
@endif
