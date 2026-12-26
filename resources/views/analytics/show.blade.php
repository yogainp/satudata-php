@extends('layouts.app')

@section('title', $payload['title'].' - Analisis Satu Data Kalbar')
@section('meta_description', $payload['description'])

@php
    $palette = ['#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48', '#0891b2'];
    $formatDate = function ($value) {
        if (! $value) return '-';
        try { return \Carbon\Carbon::parse($value)->translatedFormat('j F Y'); } catch (\Throwable) { return '-'; }
    };
    $indicatorTitle = function (array $ind) {
        $title = $ind['datasetTitle'] ?: $ind['name'];
        return $title;
    };
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
        <a href="/" class="hover:text-emerald-700">Beranda</a>
        <span class="mx-1" aria-hidden>/</span>
        <a href="/analisis" class="hover:text-emerald-700">Analisis</a>
        <span class="mx-1" aria-hidden>/</span>
        <span class="font-semibold text-slate-700">{{ $payload['title'] }}</span>
    </nav>

    <header class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $payload['title'] }}</h1>
        <p class="text-sm text-slate-600 mt-2 max-w-3xl">{{ $payload['description'] }}</p>
        <a href="/analisis" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:text-emerald-800 mt-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5" aria-hidden></i> Semua cerita analisis
        </a>
    </header>

    @if (count($payload['indicators']) === 0)
        <div role="status" class="max-w-3xl mx-auto bg-white rounded-3xl border border-slate-200/90 p-10 text-center shadow-xs">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4"><i data-lucide="shield-off" class="w-6 h-6" aria-hidden></i></div>
            <h2 class="text-lg font-bold text-slate-900 mb-2">Belum ada indikator yang memenuhi standar kualitas analisis</h2>
            <p class="text-sm text-slate-600 max-w-xl mx-auto">Cerita analisis ini hanya menampilkan indikator yang memenuhi standar kualitas tier A/B. Indikator tier C/D sengaja tidak ditampilkan agar hasil analisis tetap akurat dan dapat dipertanggungjawabkan.</p>
            @if (count($payload['excluded']) > 0)
                <div class="mt-6 text-left">
                    <div class="text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center gap-1.5"><i data-lucide="database" class="w-3.5 h-3.5"></i>Indikator definisi story yang digugurkan</div>
                    <ul class="space-y-1.5">
                        @foreach ($payload['excluded'] as $item)
                            <li class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-2 rounded-lg border border-slate-100 bg-slate-50/60 px-3 py-2">
                                <code class="text-xs font-semibold text-slate-800">{{ $item['slug'] }}</code>
                                <span class="text-xs text-slate-600">{{ $item['reason'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <p class="text-xs text-slate-500 mt-6">Data ditinjau ulang secara berkala mengikuti pemutakhiran data resmi. Sumber angka: <span class="font-semibold">BPS Provinsi Kalimantan Barat &amp; OPD Produsen Data</span> {{ portal('provinceName') }}.</p>
        </div>
    @else
        <div x-data="analyticsStory" class="space-y-6">
            {{-- Ringkasan indikator --}}
            <div class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-600 uppercase tracking-wider">Indikator analysis-ready:</span>
                    @foreach ($payload['indicators'] as $indicator)
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700" title="{{ $indicator['name'] }} — tier {{ $indicator['tier'] }}, data terakhir {{ $indicator['latestYear'] ?? '-' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $indicator['tier'] === 'A' ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden></span>
                            {{ $indicator['name'] }}
                            <span class="text-slate-400 font-medium tabular-nums">&middot; {{ $indicator['latestYear'] ?? '-' }}</span>
                        </span>
                    @endforeach
                </div>
                @if (collect($payload['indicators'])->contains('stale', true))
                    <p class="text-[11px] text-amber-800 mt-2 flex items-center gap-1"><i data-lucide="info" class="w-3 h-3" aria-hidden></i>Indikator tier B tampil dengan label &quot;data terakhir YYYY&quot; — tetap dianalisis, kehati-hatian pembacaan diperlukan.</p>
                @endif
            </div>

            @if (count($payload['excluded']) > 0)
                <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    <strong class="font-semibold">Indikator tidak ditampilkan:</strong>
                    @foreach ($payload['excluded'] as $i => $item)
                        @if ($i > 0); @endif <code class="font-mono">{{ $item['slug'] }}</code> ({{ $item['reason'] }})
                    @endforeach
                    . Halaman ini diperbarui otomatis — begitu indikator memenuhi standar kualitas tier A/B, datanya akan tampil kembali.
                </div>
            @endif

            @foreach ($payload['sections'] as $si => $section)
                <section class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-5 border-b border-slate-100">
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold text-slate-900 tracking-tight">{{ $section['title'] }}</h2>
                            @if (! empty($section['note']))
                                <p class="text-xs text-slate-500 mt-1 max-w-2xl">{{ $section['note'] }}</p>
                            @endif
                        </div>
                        @if ($section['kind'] === 'trend-multi')
                            <div class="flex flex-wrap items-center gap-1.5 sm:justify-end max-w-full">
                                @foreach ($payload['indicators'] as $indicator)
                                    <x-quality-badge :quality="['slug' => $indicator['slug'], 'tier' => $indicator['tier'], 'latest_year' => $indicator['latestYear'], 'tier_reasons' => []]" :compact="true" />
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-6">
                        @if ($section['kind'] === 'trend-multi')
                            <div id="story-trend-multi-{{ $si }}" style="width: 100%; height: 360px" role="img" aria-label="Tren {{ count($section['series']) }} seri dalam {{ $section['unit'] }}"></div>
                            @if (! empty($section['hasAggregatedYears']))
                                <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3"><i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0"></i><span>Sebagian tahun menampilkan agregasi kab/kota (rerata/sum) karena record provinsi tidak tersedia.</span></p>
                            @endif

                        @elseif ($section['kind'] === 'trend-per-indicator')
                            <div class="space-y-6">
                                @foreach ($section['items'] as $ii => $item)
                                    @php $ind = $item['indicator']; @endphp
                                    <article class="rounded-2xl border border-slate-200 p-4 sm:p-5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                            <h3 class="font-bold text-slate-900 text-sm">{{ $ind['name'] }}</h3>
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($ind['stale'])
                                                    <span class="inline-flex items-center rounded-md bg-amber-50 border border-amber-200 text-amber-800 px-2 py-0.5 text-[11px] font-semibold">data terakhir {{ $ind['latestYear'] ?? '-' }}</span>
                                                @endif
                                                <x-quality-badge :quality="['slug' => $ind['slug'], 'tier' => $ind['tier'], 'latest_year' => $ind['latestYear'], 'tier_reasons' => []]" :compact="true" />
                                            </div>
                                        </div>
                                        <div id="story-trend-{{ $si }}-{{ $ii }}" style="width: 100%; height: 280px" role="img" aria-label="Tren {{ $ind['name'] }} dalam {{ $ind['unit'] }}"></div>
                                        <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3">
                                            <i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0"></i>
                                            <span>Tahun kosong pada grafik = tidak ada data pada tahun tersebut (tanpa interpolasi).
                                                @if (! empty($ind['datasetSlug']))
                                                    <a href="/dataset/{{ $ind['datasetSlug'] }}" class="inline-flex items-center gap-0.5 text-emerald-700 font-semibold hover:text-emerald-600">Lihat dataset <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
                                                @endif
                                            </span>
                                        </p>
                                    </article>
                                @endforeach
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>

                        @elseif ($section['kind'] === 'ranking-per-indicator')
                            <div class="space-y-6">
                                @foreach ($section['items'] as $ii => $item)
                                    @php $ind = $item['indicator']; @endphp
                                    <article x-data="{ si: {{ $si }}, ii: {{ $ii }} }" class="rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h3 class="font-bold text-slate-900 text-sm">{{ $ind['name'] }}</h3>
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($ind['stale'])
                                                    <span class="inline-flex items-center rounded-md bg-amber-50 border border-amber-200 text-amber-800 px-2 py-0.5 text-[11px] font-semibold">data terakhir {{ $ind['latestYear'] ?? '-' }}</span>
                                                @endif
                                                <x-quality-badge :quality="['slug' => $ind['slug'], 'tier' => $ind['tier'], 'latest_year' => $ind['latestYear'], 'tier_reasons' => []]" :compact="true" />
                                                <select :value="rankingYear(si, ii, rankingItem(si, ii))" @change="setRankingYear(si, ii, $event.target.value)" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-800" aria-label="Pilih tahun peringkat">
                                                    <template x-for="yr in rankingYears(rankingItem(si, ii))" :key="yr"><option :value="yr" x-text="yr"></option></template>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                                            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/80">
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800" x-text="rankingItem(si, ii).indicator.polarity === 'negative' ? 'Terendah (Terbaik)' : 'Tertinggi (#1)'"></div>
                                                <div class="font-black text-slate-900 text-sm truncate mt-0.5" x-text="rankingModel(si, ii).best?.regionName || '-'"></div>
                                                <div class="text-xs font-bold text-emerald-800 tabular-nums" x-text="fmtNumber(rankingModel(si, ii).best?.value, 2) + ' ' + {{ js_json($ind['unit']) }}"></div>
                                            </div>
                                            <div class="p-3 rounded-xl bg-slate-900 text-white">
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Rerata Kab/Kota</div>
                                                <div class="font-black text-sm tabular-nums mt-0.5" x-text="fmtNumber(rankingModel(si, ii).benchmark, 2) + ' ' + {{ js_json($ind['unit']) }}"></div>
                                                <div class="text-[10px] text-slate-400" x-text="rankingModel(si, ii).superiorCount + ' dari ' + rankingModel(si, ii).rows.length + ' wilayah di atas rerata'"></div>
                                            </div>
                                            <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80">
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-900" x-text="rankingItem(si, ii).indicator.polarity === 'negative' ? 'Tertinggi (Perhatian)' : 'Perlu Peningkatan'"></div>
                                                <div class="font-black text-slate-900 text-sm truncate mt-0.5" x-text="rankingModel(si, ii).worst?.regionName || '-'"></div>
                                                <div class="text-xs font-bold text-amber-800 tabular-nums" x-text="fmtNumber(rankingModel(si, ii).worst?.value, 2) + ' ' + {{ js_json($ind['unit']) }}"></div>
                                            </div>
                                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Rentang Selisih</div>
                                                <div class="font-black text-slate-900 text-sm tabular-nums mt-0.5" x-text="fmtNumber(rankingModel(si, ii).disparityAbs, 2) + ' ' + {{ js_json($ind['unit']) }}"></div>
                                                <div class="text-[10px] text-slate-500" x-text="'Rasio ' + Number(rankingModel(si, ii).disparityRatio).toFixed(2) + 'x lipat'"></div>
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            <template x-for="row in rankingModel(si, ii).rows" :key="row.regionCode">
                                                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                                                    <div class="sm:w-56 shrink-0 flex items-center gap-2">
                                                        <span class="text-[10px] font-mono text-slate-400" x-text="row.regionCode"></span>
                                                        <span class="text-xs font-bold text-slate-800 truncate" x-text="row.regionName"></span>
                                                        <span class="text-[10px] font-semibold shrink-0" :class="row.isSuperior ? 'text-emerald-700' : 'text-rose-600'" x-text="row.isSuperior ? '▲' : '▼'"></span>
                                                    </div>
                                                    <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                                        <div class="h-full rounded-full" :class="row.isSuperior ? 'bg-emerald-600' : (rankingItem(si, ii).indicator.polarity === 'negative' ? 'bg-rose-500' : 'bg-amber-500')" :style="`width: ${rankingBarWidth(row.value, rankingModel(si, ii))}%`"></div>
                                                    </div>
                                                    <div class="sm:w-44 shrink-0 flex items-center justify-between sm:justify-end gap-2 text-xs tabular-nums">
                                                        <span class="font-black text-slate-900" x-text="fmtNumber(row.value, 2)"></span>
                                                        <span class="text-[10px] font-bold" :class="row.isSuperior ? 'text-emerald-700' : 'text-rose-600'" x-text="rankingDiffLabel(row.diffPct)"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </article>
                                @endforeach
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>

                        @elseif ($section['kind'] === 'choropleth')
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-4">
                                    <i data-lucide="map-pin" class="w-4 h-4 text-emerald-700" aria-hidden></i>
                                    <label class="text-xs font-semibold text-slate-600">Pilih indikator:</label>
                                    <select :value="choroIndex" @change="setChoroIndex($event.target.value)" class="w-full sm:w-auto max-w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                        <template x-for="(it, idx) in (choroSection?.items || [])" :key="it.indicator.slug"><option :value="idx" x-text="it.indicator.name"></option></template>
                                    </select>
                                    <template x-if="choroItem?.indicator?.stale">
                                        <span class="inline-flex items-center rounded-md bg-amber-50 border border-amber-200 text-amber-800 px-2 py-0.5 text-[11px] font-semibold" x-text="'data terakhir ' + (choroItem?.indicator?.latestYear ?? '-')"></span>
                                    </template>
                                    <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-bold bg-emerald-50 text-emerald-800 border-emerald-200" x-text="'Kualitas ' + (choroItem?.indicator?.tier || '-')"></span>
                                </div>

                                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 pb-4 border-b border-slate-100">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-bold text-slate-900">Peta Tematik Spasial Kalimantan Barat</h4>
                                                <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">14 Kab/Kota</span>
                                            </div>
                                            <p class="text-xs text-slate-500 mt-0.5">Warna mengikuti polaritas indikator; wilayah tanpa data tampil abu-abu.</p>
                                        </div>
                                        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl overflow-x-auto max-w-full thin-scroll">
                                            <span class="text-xs font-semibold text-slate-500 px-2 shrink-0">Tahun:</span>
                                            <template x-for="y in choroYears" :key="y">
                                                <button @click="choroYear = y" :class="choroYear === y ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums transition cursor-pointer shrink-0" x-text="y"></button>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="relative w-full aspect-[16/11] bg-slate-50/50 rounded-xl overflow-hidden border border-slate-100 flex items-center justify-center p-2">
                                        <svg viewBox="20 15 640 590" class="w-full h-full max-h-[500px]" preserveAspectRatio="xMidYMid meet">
                                            @foreach ($svgPaths as $r)
                                                <g>
                                                    <path d="{{ $r['d'] }}" :fill="choroFill('{{ $r['code'] }}')" stroke="#ffffff" stroke-width="1.2" stroke-linejoin="round" class="transition-all duration-200 cursor-pointer hover:opacity-85" @mouseenter="enterChoro({ code: '{{ $r['code'] }}', name: {{ js_json($r['name']) }} })" @mouseleave="choroHover = null"></path>
                                                    <text x="{{ $r['labelX'] }}" y="{{ $r['labelY'] }}" text-anchor="middle" class="text-[10px] font-bold fill-slate-800 pointer-events-none select-none">{{ str_replace(['Kab. ', 'Kota '], '', $r['name']) }}</text>
                                                </g>
                                            @endforeach
                                        </svg>
                                        <div x-show="choroHover" x-cloak class="absolute top-4 left-4 bg-slate-900/95 text-white backdrop-blur-xs p-3.5 rounded-xl shadow-xl text-xs z-20 border border-slate-700 min-w-[210px]">
                                            <div class="font-bold text-emerald-300 text-sm" x-text="choroHover?.name"></div>
                                            <div class="text-slate-300 font-medium tabular-nums mt-2">Capaian (<span x-text="choroYear"></span>): <strong class="text-white text-base" x-text="choroHover?.value === null || choroHover?.value === undefined ? '-' : fmtNumber(choroHover.value, 2)"></strong> <span class="text-[11px] text-slate-300" x-text="choroItem?.indicator?.unit || ''"></span></div>
                                            <div class="text-[10px] text-slate-400 mt-1 border-t border-slate-800 pt-1.5">Kode BPS: <span x-text="choroHover?.code"></span></div>
                                        </div>
                                    </div>
                                </div>

                                <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3">
                                    <i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0"></i>
                                    <span>Warna peta mengikuti polaritas indikator; wilayah tanpa data pada tahun terpilih tampil abu-abu (tanpa angka rekayasa). Angka terbaca pada tooltip.
                                        <template x-if="choroItem?.indicator?.datasetSlug"><a :href="'/dataset/' + choroItem.indicator.datasetSlug" class="inline-flex items-center gap-0.5 text-emerald-700 font-semibold hover:text-emerald-600">Lihat dataset <i data-lucide="arrow-right" class="w-3 h-3"></i></a></template>
                                    </span>
                                </p>
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>

                        @elseif ($section['kind'] === 'head-to-head')
                            <div class="space-y-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="text-xs font-semibold text-slate-600">Indikator:</label>
                                    <select x-model.number="h2hIndex" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                        <template x-for="(it, idx) in (h2hSection?.items || [])" :key="it.indicator.slug"><option :value="idx" x-text="it.indicator.name"></option></template>
                                    </select>
                                    <template x-if="h2hItem?.indicator?.stale"><span class="inline-flex items-center rounded-md bg-amber-50 border border-amber-200 text-amber-800 px-2 py-0.5 text-[11px] font-semibold" x-text="'data terakhir ' + (h2hItem?.indicator?.latestYear ?? '-')"></span></template>
                                    <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-bold bg-emerald-50 text-emerald-800 border-emerald-200" x-text="'Kualitas ' + (h2hItem?.indicator?.tier || '-')"></span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <label class="text-xs font-semibold text-slate-600 shrink-0">Wilayah A:</label>
                                        <select x-model="h2hRegionA" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-800">
                                            <template x-for="r in kabKotaRegions" :key="r.code"><option :value="r.code" x-text="r.name"></option></template>
                                        </select>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                        <label class="text-xs font-semibold text-slate-600 shrink-0">Wilayah B:</label>
                                        <select x-model="h2hRegionB" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-800">
                                            <template x-for="r in kabKotaRegions" :key="r.code"><option :value="r.code" x-text="r.name"></option></template>
                                        </select>
                                    </div>
                                </div>
                                <div id="story-h2h-chart" style="width: 100%; height: 340px"></div>

                                <template x-if="h2hItem?.latestGap && h2hItem.latestGap.gap.reportedRegions > 0">
                                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                                            <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold" x-text="'Tertinggi ' + h2hItem.latestGap.year"></div>
                                            <template x-if="h2hItem.latestGap.gap.highest">
                                                <div>
                                                    <div class="mt-1 font-bold text-slate-900 text-sm truncate" x-text="h2hItem.latestGap.gap.highest.regionName || h2hItem.latestGap.gap.highest.regionCode"></div>
                                                    <div class="tabular-nums font-semibold text-slate-900 text-sm" x-text="fmtNumber(h2hItem.latestGap.gap.highest.value, 2) + ' ' + h2hItem.indicator.unit"></div>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                                            <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold" x-text="'Terendah ' + h2hItem.latestGap.year"></div>
                                            <template x-if="h2hItem.latestGap.gap.lowest">
                                                <div>
                                                    <div class="mt-1 font-bold text-slate-900 text-sm truncate" x-text="h2hItem.latestGap.gap.lowest.regionName || h2hItem.latestGap.gap.lowest.regionCode"></div>
                                                    <div class="tabular-nums font-semibold text-slate-900 text-sm" x-text="fmtNumber(h2hItem.latestGap.gap.lowest.value, 2) + ' ' + h2hItem.indicator.unit"></div>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                                            <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Gap / Rasio</div>
                                            <div class="mt-1 text-sm text-slate-900">
                                                <span class="tabular-nums font-semibold" x-text="fmtNumber(h2hItem.latestGap.gap.gap, 2) + ' ' + h2hItem.indicator.unit"></span>
                                                <span x-show="h2hItem.latestGap.gap.ratio != null" class="text-slate-500"> · rasio <span class="tabular-nums font-semibold text-slate-900" x-text="fmtNumber(h2hItem.latestGap.gap.ratio, 2) + '×'"></span></span>
                                            </div>
                                        </div>
                                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                                            <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold" x-text="'Rerata ' + h2hItem.latestGap.gap.reportedRegions + ' wilayah'"></div>
                                            <div class="mt-1 tabular-nums font-semibold text-slate-900 text-sm" x-text="fmtNumber(h2hItem.latestGap.gap.mean, 2) + ' ' + h2hItem.indicator.unit"></div>
                                            <template x-if="h2hItem.latestGap.gap.provinceValue != null">
                                                <div class="text-[11px] text-slate-500 mt-1">Record provinsi resmi: <span class="tabular-nums font-semibold" x-text="fmtNumber(h2hItem.latestGap.gap.provinceValue, 2)"></span></div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3"><i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0"></i><span>Rerata adalah statistik deskriptif wilayah pelapor, bukan angka resmi provinsi. Tahun disparitas = tahun terakhir yang punya ≥2 wilayah pelapor.</span></p>
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>

                        @elseif ($section['kind'] === 'share-table')
                            <div class="space-y-8">
                                @foreach ($section['items'] as $item)
                                    @php $ind = $item['indicator']; $share = $item['share']; @endphp
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                            <div>
                                                <h3 class="font-bold text-slate-900 text-sm">{{ $ind['name'] }}</h3>
                                                <p class="text-[11px] text-slate-500">Tahun {{ $item['year'] ?? '-' }} · {{ $share['reportedRegions'] }} wilayah melapor · total <span class="tabular-nums font-semibold">{{ format_number($share['total']) }}</span> {{ $ind['unit'] }}</p>
                                            </div>
                                            @if ($share['top3SharePct'] !== null)
                                                <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700"><i data-lucide="percent" class="w-3 h-3"></i>3 wilayah teratas: <span class="tabular-nums">{{ format_number($share['top3SharePct']) }}%</span></span>
                                            @endif
                                        </div>
                                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                                            <table class="w-full text-sm">
                                                <thead><tr class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                                    <th class="px-4 py-2.5 font-semibold">Wilayah</th><th class="px-4 py-2.5 font-semibold text-right">Nilai</th><th class="px-4 py-2.5 font-semibold text-right">Share</th>
                                                </tr></thead>
                                                <tbody>
                                                    @foreach ($share['rows'] as $idx => $row)
                                                        @php
                                                            $badge = $idx === 0 ? 'bg-emerald-600 text-white' : ($idx === 1 ? 'bg-emerald-400 text-white' : ($idx === 2 ? 'bg-emerald-200 text-emerald-800' : 'bg-slate-100 text-slate-500'));
                                                        @endphp
                                                        <tr class="border-t border-slate-100">
                                                            <td class="px-4 py-2 text-slate-800"><span class="inline-flex items-center gap-2"><span class="w-5 h-5 rounded-full {{ $badge }} text-[10px] font-bold inline-flex items-center justify-center">{{ $idx + 1 }}</span>{{ $row['regionName'] ?? $row['regionCode'] }}</span></td>
                                                            <td class="px-4 py-2 text-right tabular-nums font-semibold text-slate-900">{{ format_number($row['value'], 2) }}</td>
                                                            <td class="px-4 py-2 text-right tabular-nums font-bold text-slate-900">{{ format_number($row['sharePct']) }}%</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        @if (count($share['rows']) === 0)<p class="text-xs text-slate-500">Tidak ada wilayah melapor pada tahun ini.</p>@endif
                                    </div>
                                @endforeach
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>

                        @elseif ($section['kind'] === 'yoy-table')
                            <div class="space-y-8">
                                @foreach ($section['items'] as $item)
                                    @php $ind = $item['indicator']; @endphp
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                            <h3 class="font-bold text-slate-900 text-sm">{{ $ind['name'] }}</h3>
                                            @if ($item['latestYear'] !== null)
                                                <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-700"><i data-lucide="users" class="w-3 h-3"></i>{{ $item['latestYear'] }}: <span class="tabular-nums">{{ format_number($item['latestValue']) }}</span> {{ $ind['unit'] }}</span>
                                            @endif
                                        </div>
                                        @if (count($item['yoy']) === 0)
                                            <p class="text-xs text-slate-500">Belum ada pasangan tahun berurutan yang keduanya terisi — YoY tidak dihitung (tanpa bridging lintas tahun kosong).</p>
                                        @else
                                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                                <table class="w-full text-sm">
                                                    <thead><tr class="bg-slate-50 text-left text-[11px] uppercase tracking-wider text-slate-500">
                                                        <th class="px-4 py-2.5 font-semibold">Tahun</th><th class="px-4 py-2.5 font-semibold text-right">Nilai</th><th class="px-4 py-2.5 font-semibold">YoY</th>
                                                    </tr></thead>
                                                    <tbody>
                                                        @foreach (collect($item['yoy'])->sortByDesc('year') as $point)
                                                            <tr class="border-t border-slate-100">
                                                                <td class="px-4 py-2 text-slate-800 tabular-nums font-semibold">{{ $point['year'] }}<span class="text-slate-400 font-normal"> vs {{ $point['previousYear'] }}</span></td>
                                                                <td class="px-4 py-2 text-right tabular-nums">{{ format_number($point['previousValue']) }} → <span class="font-bold text-slate-900">{{ format_number($point['value']) }}</span></td>
                                                                <td class="px-4 py-2"><x-delta-badge :value="$point['deltaPercent']" :polarity="$ind['polarity']" period-label="YoY" size="sm" /></td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                        <p class="text-[11px] text-slate-500 mt-2">YoY hanya dihitung antara dua tahun berurutan yang keduanya terisi; warna membaik/perlu perhatian mengikuti polaritas indikator.</p>
                                    </div>
                                @endforeach
                                @include('analytics.partials.skip-note', ['skipped' => $section['skipped'] ?? []])
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <footer class="mt-8 text-xs text-slate-500 border-t border-slate-100 pt-6 space-y-1.5">
            <p class="flex items-start gap-1.5"><i data-lucide="database" class="w-3 h-3 mt-0.5 shrink-0" aria-hidden></i><span>Seluruh angka halaman ini dihitung dari lapis kanonik <span class="font-mono">data_records</span> ({{ portal('provinceName') }}, deret tahunan, tanpa record needs_review) oleh lapis komputasi murni analytics. Snapshot kualitas dihitung sistem per {{ $formatDate($payload['qualityComputedAt']) }}.</span></p>
            <p>Data mentah &amp; metadata tiap indikator: lihat tautan dataset pada tiap kartu atau jelajahi <a href="/dataset" class="text-emerald-700 font-semibold hover:text-emerald-600">Katalog Dataset</a>.</p>
        </footer>
    @endif
</div>
@endsection

@push('scripts')
<script>
window.__STORY__ = {!! js_json(['payload' => $payload]) !!};
</script>
@endpush
