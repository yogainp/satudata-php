@props([
    'label' => '',
    'value' => null,
    'unit' => '',
    'deltaYoY' => null,
    'polarity' => 'positive',
    'subtext' => null,
    'marker' => null,
])

<div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between">
    <div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider line-clamp-1">{{ $label }}</span>
        </div>
        <div class="flex flex-wrap sm:flex-nowrap items-baseline justify-between gap-1.5 sm:gap-2">
            <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                @if ($marker)
                    <span class="mr-1 text-amber-600" title="Data sementara (provisional)">{{ $marker }}</span>
                @endif
                @if (is_numeric($value))
                    {{ format_number($value, 2) }}
                @else
                    {{ $value ?: '-' }}
                @endif
                @if ($unit)
                    <span class="ml-1 text-[11px] sm:text-xs font-normal text-slate-500 font-sans">{{ $unit }}</span>
                @endif
            </div>
            @if ($deltaYoY !== null)
                <div class="shrink-0 mt-1 sm:mt-0">
                    <x-delta-badge :value="$deltaYoY" :polarity="$polarity" period-label="YoY" />
                </div>
            @endif
        </div>
    </div>
    @if ($subtext)
        <div class="mt-2 text-[10px] sm:text-[11px] text-slate-600 font-normal truncate">{{ $subtext }}</div>
    @endif
</div>
