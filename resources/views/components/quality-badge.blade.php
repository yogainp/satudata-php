@props([
    'quality' => null,
    'compact' => false,
])

@php
    $styles = [
        'A' => ['label' => 'Kualitas A', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'hint' => 'Deret panjang, segar, konsisten, terverifikasi rentang wajar.'],
        'B' => ['label' => 'Kualitas B', 'classes' => 'bg-amber-50 text-amber-800 border-amber-200', 'hint' => 'Data cukup — stale >3 thn atau coverage 70–90%. Cek tahun terakhir.'],
        'C' => ['label' => 'Kualitas C', 'classes' => 'bg-slate-100 text-slate-700 border-slate-200', 'hint' => 'Snapshot 1–2 tahun — tanpa tren.'],
        'D' => ['label' => 'Kualitas D', 'classes' => 'bg-rose-50 text-rose-800 border-rose-200', 'hint' => 'Ada nilai di luar rentang wajar / inkonsistensi agregat — perlu review.'],
    ];
@endphp

@if (is_array($quality) && ! empty($quality['tier']) && isset($styles[$quality['tier']]))
    @php
        $tier = $quality['tier'];
        $style = $styles[$tier];
        $latestYear = $quality['latest_year'] ?? null;
        $computed = ! empty($quality['computed_at']) ? \Carbon\Carbon::parse($quality['computed_at'])->translatedFormat('j F Y') : '-';
        $title = 'Kualitas '.$tier.' — '.$style['hint'].' (diperbarui '.$computed.')';
    @endphp
    <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-bold {{ $style['classes'] }}" title="{{ $title }}">
        <i data-lucide="shield-check" class="w-3 h-3 shrink-0"></i>
        <span>{{ $compact ? $tier : $style['label'] }}</span>
        @if ($latestYear)
            <span class="font-semibold opacity-80">&middot; data terakhir {{ $latestYear }}</span>
        @endif
    </span>
@endif
