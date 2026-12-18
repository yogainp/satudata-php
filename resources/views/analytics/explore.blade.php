@extends('layouts.app')

@section('title', 'Eksplorasi Lintas-Indikator - '.portal('name'))
@section('meta_description', 'Sandingkan dua indikator pembangunan Kalimantan Barat secara bebas melalui scatter plot korelasi 14 kabupaten/kota dan grafik tren ganda.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="crossExplorer">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
        <a href="/" class="hover:text-emerald-700">Beranda</a>
        <span class="mx-1">/</span>
        <a href="/analisis" class="hover:text-emerald-700">Analisis</a>
        <span class="mx-1">/</span>
        <span class="font-semibold text-slate-700">Eksplorasi Lintas-Indikator</span>
    </nav>

    <header class="mb-8">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-3 border border-emerald-200">
            <i data-lucide="git-compare" class="w-3.5 h-3.5"></i>
            <span>Analisis Kustom Lintas-Sektor</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Eksplorasi Korelasi Lintas-Indikator</h1>
        <p class="text-sm text-slate-600 mt-1.5 max-w-3xl">Pilih dua indikator berbeda untuk melihat pola keterkaitan antar 14 kabupaten/kota di Kalimantan Barat (Scatter Plot + korelasi Pearson) serta perbandingan tren provinsi.</p>
    </header>

    {{-- Selector Panel --}}
    <div class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs mb-8 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end text-xs">
        <div class="lg:col-span-5">
            <label class="block font-bold text-emerald-800 mb-1.5">Indikator Sumbu X (Horizontal):</label>
            <select x-model="slugX" class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-800 outline-none focus:border-emerald-500 cursor-pointer">
                <template x-for="ind in indicators" :key="ind.slug">
                    <option :value="ind.slug" x-text="ind.title + ' (' + ind.unit + ')'"></option>
                </template>
            </select>
        </div>
        <div class="lg:col-span-5">
            <label class="block font-bold text-blue-800 mb-1.5">Indikator Sumbu Y (Vertikal):</label>
            <select x-model="slugY" class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-800 outline-none focus:border-blue-500 cursor-pointer">
                <template x-for="ind in indicators" :key="ind.slug">
                    <option :value="ind.slug" x-text="ind.title + ' (' + ind.unit + ')'"></option>
                </template>
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="block font-bold text-slate-700 mb-1.5">Tahun Irisan:</label>
            <select x-model.number="selectedYear" class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 outline-none focus:border-emerald-500 cursor-pointer">
                <template x-for="yr in sharedYears" :key="yr">
                    <option :value="yr" x-text="yr"></option>
                </template>
            </select>
        </div>
    </div>

    {{-- Summary Metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Korelasi Pearson (r)</div>
            <div class="text-3xl font-black text-slate-900 tabular-nums mt-1" x-text="pearsonR !== null ? pearsonR.toFixed(3) : '-'"></div>
            <div class="text-xs font-semibold mt-1" :class="pearsonR === null ? 'text-slate-400' : (Math.abs(pearsonR) >= 0.5 ? 'text-emerald-700' : 'text-amber-700')" x-text="pearsonLabel"></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Wilayah Terbanding</div>
            <div class="text-3xl font-black text-slate-900 tabular-nums mt-1" x-text="pairedRegions.length + ' Daerah'"></div>
            <div class="text-xs text-slate-500 mt-1">Tahun irisan <strong x-text="selectedYear || '-'"></strong></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Catatan Statistik</div>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Korelasi menunjukkan keterkaitan pola antar-wilayah, bukan hubungan sebab-akibat langsung. Gunakan untuk eksplorasi awal kebijakan.</p>
        </div>
    </div>

    {{-- Scatter Plot --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Sebaran 14 Kabupaten/Kota (Scatter Plot) — Tahun <span x-text="selectedYear || '-'"></span></h2>
                <p class="text-xs text-slate-500 mt-0.5"><span x-text="indX?.title"></span> vs <span x-text="indY?.title"></span></p>
            </div>
            <button type="button" @click="downloadPng('explorerScatterChart', 'scatter')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer self-start sm:self-auto">
                <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i><span>Simpan PNG</span>
            </button>
        </div>
        <div x-show="pairedRegions.length === 0" x-cloak class="py-12 text-center text-sm text-slate-500">
            Kedua indikator belum memiliki data level kabupaten/kota pada tahun yang sama. Coba pilih kombinasi indikator atau tahun lain.
        </div>
        <div x-show="pairedRegions.length > 0" id="explorerScatterChart" style="width: 100%; height: 400px;"></div>
    </section>

    {{-- Dual-Axis Provincial Trend --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Perbandingan Tren Provinsi (Sumbu Ganda)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perkembangan kedua indikator secara berdampingan pada level Provinsi Kalimantan Barat.</p>
            </div>
            <button type="button" @click="downloadPng('explorerDualTrendChart', 'tren_ganda')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer self-start sm:self-auto">
                <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i><span>Simpan PNG</span>
            </button>
        </div>
        <div id="explorerDualTrendChart" style="width: 100%; height: 340px;"></div>
    </section>

    {{-- Paired Data Table --}}
    <section x-show="pairedRegions.length > 0" class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Tabel Pasangan Data Wilayah (Tahun <span x-text="selectedYear"></span>)</h2>
            <span class="text-xs text-slate-500">Klik nama wilayah untuk membuka Profil Wilayah</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Kode BPS</th>
                        <th class="py-3 px-4">Kabupaten / Kota</th>
                        <th class="py-3 px-4 text-right" x-text="(indX?.title || 'X') + ' (' + (indX?.unit || '') + ')'"></th>
                        <th class="py-3 px-4 text-right" x-text="(indY?.title || 'Y') + ' (' + (indY?.unit || '') + ')'"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in pairedRegions" :key="row.code">
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 font-mono text-slate-500" x-text="row.code"></td>
                            <td class="py-3 px-4"><a :href="'/wilayah/' + row.code" class="font-bold text-slate-900 hover:text-emerald-700 transition" x-text="row.name"></a></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-800 tabular-nums" x-text="fmtNumber(row.x, 2)"></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-blue-800 tabular-nums" x-text="fmtNumber(row.y, 2)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
window.__EXPLORER__ = {!! js_json([
    'indicators' => $indicators,
    'regions' => $regions,
    'provinceCode' => $provinceCode,
]) !!};
</script>
@endpush
