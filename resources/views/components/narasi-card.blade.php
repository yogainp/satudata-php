@props([
    'dataset' => [],
    'themeColor' => 'emerald',
    'sparkline' => [],
    'provinceCode' => '6100',
])

@php
    $theme = [
        'emerald' => ['hex' => '#059669', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'blue' => ['hex' => '#2563eb', 'badge' => 'bg-blue-50 text-blue-800 border-blue-200'],
        'rose' => ['hex' => '#e11d48', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],
    ][$themeColor] ?? ['hex' => '#059669', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'];

    $spark = $sparkline;
    if (count($spark) < 2) {
        $provRecords = array_values(array_filter($dataset['records'] ?? [], fn ($r) => ($r['region_code'] ?? null) === $provinceCode && (empty($r['category_code']) || $r['category_code'] === 'P0')));
        usort($provRecords, fn ($a, $b) => $a['year'] <=> $b['year']);
        $spark = array_map(fn ($r) => ['label' => (string) $r['year'], 'value' => (float) $r['value']], $provRecords);
    }

    $orgName = $dataset['organization']['name'] ?? '';
    $orgShort = $orgName;
    if (str_contains($orgName, 'Bappeda') || str_contains($orgName, 'Badan Perencanaan')) $orgShort = 'Bappeda Kalbar';
    elseif (str_contains($orgName, 'Kelautan') || str_contains($orgName, 'Perikanan')) $orgShort = 'Dinas Kelautan & Perikanan';
    elseif (str_contains($orgName, 'Kesehatan')) $orgShort = 'Dinas Kesehatan Kalbar';
    elseif (str_contains($orgName, 'Pekerjaan') || str_contains($orgName, 'PUPR')) $orgShort = 'Dinas PUPR Kalbar';
    elseif (str_contains($orgName, 'Pendidikan') || str_contains($orgName, 'Dikbud')) $orgShort = 'Dinas Pendidikan Kalbar';
    elseif (str_contains($orgName, 'Lingkungan') || str_contains($orgName, 'DLHK')) $orgShort = 'Dinas Lingkungan Hidup';
    elseif (str_contains($orgName, 'Tenaga Kerja') || str_contains($orgName, 'Disnaker')) $orgShort = 'Dinas Tenaga Kerja';
    elseif (str_contains($orgName, 'Pertanian') || str_contains($orgName, 'Distan')) $orgShort = 'Dinas Pertanian & TPH';
    elseif (str_contains($orgName, 'Komunikasi') || str_contains($orgName, 'Diskominfo')) $orgShort = 'Diskominfo Kalbar';
    else $orgShort = trim(preg_replace('/\s*\/.*$/', '', $orgName) ?? $orgName);
@endphp

<div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-xl hover:border-emerald-300 transition-all duration-300 p-5 flex flex-col justify-between group">
    <div>
        <div class="flex items-center justify-between text-xs text-slate-400 mb-3">
            <span class="inline-flex items-center gap-1 font-bold px-2.5 py-0.5 rounded-full border text-[11px] {{ $theme['badge'] }}">
                {{ $dataset['topic']['name'] ?? '-' }}
            </span>
            <span class="text-[11px] text-slate-500 font-medium tabular-nums">
                {{ strtoupper($dataset['frequency'] ?? '') }} &bull; {{ $dataset['latestRecord']['year'] ?? 'Mutakhir' }}
            </span>
        </div>

        <a href="/dataset/{{ $dataset['slug'] }}">
            <h3 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition leading-snug cursor-pointer">
                {{ $dataset['title'] }}
            </h3>
        </a>
        <p class="text-xs text-slate-500 mt-1.5 line-clamp-2 leading-relaxed">{{ $dataset['description'] }}</p>

        <div class="mt-4 p-3.5 bg-slate-50 rounded-2xl flex items-center justify-between border border-slate-100">
            <div>
                <div class="text-[10px] text-slate-600 uppercase font-semibold tracking-wider">
                    Capaian Terakhir ({{ $dataset['latestRecord']['year'] ?? 'Mutakhir' }})
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5 tabular-nums">
                    {{ format_number($dataset['latestRecord']['value'] ?? null, 2) }}
                    <span class="text-xs font-normal text-slate-500">{{ $dataset['unit'] }}</span>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] text-slate-600 uppercase font-semibold tracking-wider">Pertumbuhan YoY</div>
                <div class="mt-0.5">
                    <x-delta-badge :value="$dataset['deltaYoY'] ?? null" :polarity="$dataset['polarity'] ?? 'positive'" period-label="YoY" />
                </div>
            </div>
        </div>

        <div class="mt-3 bg-slate-50/70 rounded-2xl p-3 border border-slate-100">
            <div class="flex justify-between text-[10px] text-slate-500 mb-2 font-medium">
                <span>
                    Tren Provinsi (
                    @if (count($spark) > 0)
                        {{ $spark[0]['label'] }}–{{ $spark[count($spark) - 1]['label'] }}
                    @else
                        Time Series
                    @endif
                    )
                </span>
                <span class="font-semibold text-slate-600">{{ ($dataset['polarity'] ?? 'positive') === 'negative' ? 'Turun = Membaik' : 'Naik = Membaik' }}</span>
            </div>
            <x-sparkline :data="$spark" :color="$theme['hex']" :unit="$dataset['unit'] ?? ''" :height="65" />
        </div>

        @if (! empty($dataset['insight']['headline']))
            <div class="mt-3 p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100/80 text-[11px] text-emerald-950 flex items-start gap-2">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5"></i>
                <span class="line-clamp-2 leading-snug font-medium">&ldquo;{{ $dataset['insight']['headline'] }}&rdquo;</span>
            </div>
        @endif
    </div>

    <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-500 font-medium text-[11px] truncate max-w-[160px]" title="{{ $orgName }}">{{ $orgShort }}</span>
        <a href="/dataset/{{ $dataset['slug'] }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-900 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition group-hover:bg-emerald-600">
            <span>Detail</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</div>
