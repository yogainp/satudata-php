@extends('layouts.app')

@section('title', 'Profil '.$region['name'].' - '.portal('name'))
@section('meta_description', 'Rangkuman indikator pembangunan resmi untuk '.$region['name'].' (Kode BPS '.$region['code'].') beserta perbandingan terhadap rata-rata Provinsi Kalimantan Barat.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="{ search: '', topic: 'all', items: {{ js_json($indicators) }}, get filtered() { const q = this.search.trim().toLowerCase(); return this.items.filter(i => (this.topic === 'all' || i.topic_slug === this.topic) && (!q || `${i.title} ${i.topic_name} ${i.org_name}`.toLowerCase().includes(q))); } }">
    {{-- Breadcrumb & Region Switcher --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 flex items-center gap-1.5">
            <a href="/" class="hover:text-emerald-700">Beranda</a>
            <span>/</span>
            <a href="/wilayah" class="hover:text-emerald-700">Profil Wilayah</a>
            <span>/</span>
            <span class="font-semibold text-slate-700">{{ $region['name'] }}</span>
        </nav>
        <div class="flex flex-wrap items-center gap-2">
            <select onchange="if(this.value) window.location.href='/wilayah/' + this.value" aria-label="Pindah ke wilayah lain" class="w-full sm:w-auto max-w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none focus:border-emerald-500 cursor-pointer">
                @foreach ($allRegions as $r)
                    <option value="{{ $r['code'] }}" @selected((string) $r['code'] === (string) $region['code'])>{{ $r['code'] }} — {{ $r['name'] }}</option>
                @endforeach
            </select>
            <a href="/wilayah/{{ $region['code'] }}/export" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                <span>Unduh Profil (CSV)</span>
            </a>
        </div>
    </div>

    {{-- Header Card --}}
    <header class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="text-xs font-mono font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">Kode BPS: {{ $region['code'] }}</span>
            <span class="text-xs font-bold uppercase px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">{{ $region['type'] }}</span>
            @if ($stats['latestYear'])
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 border border-blue-200">Data Terkini s.d. {{ $stats['latestYear'] }}</span>
            @endif
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mb-2">Profil Data {{ $region['name'] }}</h1>
        <p class="text-sm text-slate-600 max-w-3xl leading-relaxed">Rangkuman indikator makro lintas sektor untuk bahan perencanaan pembangunan daerah (RKPD/RPJMD), evaluasi kinerja wilayah, dan riset.</p>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-6 pt-6 border-t border-slate-100">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Indikator</div>
                <div class="text-2xl font-black text-slate-900 tabular-nums mt-1">{{ $stats['totalIndicators'] }}</div>
                <div class="text-[11px] text-slate-500">Lintas {{ count($topics) }} topik urusan</div>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/70">
                <div class="text-[11px] font-bold uppercase text-emerald-800">Lebih Baik vs Provinsi</div>
                <div class="text-2xl font-black text-emerald-800 tabular-nums mt-1">{{ $stats['superiorCount'] }}</div>
                <div class="text-[11px] text-emerald-700">dari {{ $stats['comparedCount'] }} indikator terbanding</div>
            </div>
            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/70">
                <div class="text-[11px] font-bold uppercase text-amber-800">Perlu Perhatian</div>
                <div class="text-2xl font-black text-amber-800 tabular-nums mt-1">{{ max(0, $stats['comparedCount'] - $stats['superiorCount']) }}</div>
                <div class="text-[11px] text-amber-700">Di bawah rerata Provinsi Kalbar</div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <div class="text-[11px] font-bold uppercase text-slate-500">Tahun Mutakhir</div>
                <div class="text-2xl font-black text-slate-900 tabular-nums mt-1">{{ $stats['latestYear'] ?? '-' }}</div>
                <div class="text-[11px] text-slate-500">Basis data resmi BPS &amp; OPD</div>
            </div>
        </div>
    </header>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs mb-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 text-xs">
        <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="text" x-model="search" placeholder="Cari indikator atau OPD produsen..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
        </div>
        <select x-model="topic" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 outline-none focus:border-emerald-500 cursor-pointer">
            <option value="all">Semua Topik ({{ count($topics) }})</option>
            @foreach ($topics as $tSlug => $tName)
                <option value="{{ $tSlug }}">{{ $tName }}</option>
            @endforeach
        </select>
        <span class="text-slate-500 font-medium self-center shrink-0 tabular-nums">Menampilkan <strong class="text-slate-900" x-text="filtered.length"></strong> indikator</span>
    </div>

    {{-- Indicator Table --}}
    <div class="sm:hidden flex items-center justify-between text-[11px] text-slate-500 mb-2 px-1">
        <span>Geser tabel ke samping untuk melihat perbandingan Kalbar</span>
        <span class="font-semibold text-emerald-700">→</span>
    </div>
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto thin-scroll">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900 text-white text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 min-w-[260px]">Indikator &amp; Produsen</th>
                        <th class="py-3.5 px-4">Topik</th>
                        <th class="py-3.5 px-4 text-center">Tahun</th>
                        <th class="py-3.5 px-4 text-right">Capaian {{ str_replace(['Kab. ', 'Kota '], '', $region['name']) }}</th>
                        <th class="py-3.5 px-4 text-right">Rerata Kalbar</th>
                        <th class="py-3.5 px-4 text-center">Posisi vs Kalbar</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="filtered.length === 0">
                        <tr><td colspan="7" class="py-10 text-center text-slate-400">Tidak ada indikator yang cocok dengan pencarian Anda.</td></tr>
                    </template>
                    <template x-for="ind in filtered" :key="ind.slug">
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4">
                                <a :href="'/dataset/' + ind.slug" class="font-bold text-slate-900 hover:text-emerald-700 transition block leading-snug" x-text="ind.title"></a>
                                <div class="text-[11px] text-slate-500 mt-0.5" x-text="ind.org_name"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold" x-text="ind.topic_name"></span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-semibold text-slate-700" x-text="ind.latest_year"></td>
                            <td class="py-3.5 px-4 text-right tabular-nums">
                                <div class="font-black text-slate-900">
                                    <span x-show="ind.is_provisional" class="text-amber-600 mr-0.5" title="Data sementara">**</span>
                                    <span x-text="fmtNumber(ind.latest_value, 2)"></span>
                                    <span class="font-normal text-[11px] text-slate-500" x-text="ind.unit"></span>
                                </div>
                                <template x-if="ind.delta_yoy !== null">
                                    <div class="text-[10px] font-semibold mt-0.5" :class="(ind.polarity === 'negative' ? ind.delta_yoy <= 0 : ind.delta_yoy >= 0) ? 'text-emerald-700' : 'text-rose-600'" x-text="fmtDelta(ind.delta_yoy) + ' YoY'"></div>
                                </template>
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums text-slate-600 font-semibold">
                                <template x-if="ind.prov_value !== null">
                                    <span x-text="fmtNumber(ind.prov_value, 2) + ' ' + ind.unit"></span>
                                </template>
                                <template x-if="ind.prov_value === null">
                                    <span class="text-slate-300">-</span>
                                </template>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <template x-if="ind.is_superior !== null">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="ind.is_superior ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'">
                                        <span x-text="ind.is_superior ? 'Lebih Baik' : 'Perlu Perhatian'"></span>
                                        <span x-show="ind.diff_pct !== null" class="opacity-80" x-text="'(' + (ind.diff_pct >= 0 ? '+' : '') + Number(ind.diff_pct).toFixed(1) + '%)'"></span>
                                    </span>
                                </template>
                                <template x-if="ind.is_superior === null">
                                    <span class="text-slate-300">-</span>
                                </template>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a :href="'/dataset/' + ind.slug + '?tab=ranking&year=' + ind.latest_year" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-600 text-slate-700 hover:text-white font-semibold transition">
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
