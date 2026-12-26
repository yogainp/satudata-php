@extends('layouts.app')

@section('title', $dataset['title'].' - '.portal('name'))
@section('meta_description', $dataset['description'])

@php
    $provinceCode = portal('provinceCode');
    $meta = $dataset['metadataSDI'] ?? null;
@endphp

@section('content')
@if ($isMetadataOnly)
    <div role="status" class="mx-auto mt-6 max-w-7xl rounded-xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-700">
        <strong class="font-semibold">Metadata-only.</strong> Dataset ini hanya berisi metadata dan sumber resmi; belum tersedia record statistik yang dapat divisualisasikan. Grafik dan narasi angka tidak ditampilkan.
    </div>
@endif
@if ($hasProvisional)
    <div role="status" class="mx-auto mt-6 max-w-7xl rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong class="font-semibold">** Data Sementara.</strong> Sebagian angka pada dataset ini berstatus provisional (belum final) dan diberi tanda <strong>**</strong>. Data tetap dapat dibaca dan diunduh, namun dapat direvisi pada pemutakhiran berikutnya.
    </div>
@endif

<div x-data="datasetDetail" :class="isPresenterMode ? 'bg-slate-900 text-white min-h-screen p-8 fixed inset-0 z-50 overflow-y-auto' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8'" class="transition-all duration-300">
    {{-- Breadcrumb & Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-6">
        <div class="flex items-center gap-2 text-xs min-w-0">
            <a href="/dataset" class="inline-flex items-center gap-1 font-semibold transition shrink-0" :class="isPresenterMode ? 'text-slate-300 hover:text-white' : 'text-emerald-700 hover:text-emerald-800'">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5 shrink-0"></i><span>Katalog</span>
            </a>
            <span class="text-slate-400 shrink-0">/</span>
            <span :class="isPresenterMode ? 'text-slate-400' : 'text-slate-500'" class="truncate">{{ $dataset['title'] }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative" @click.outside="isDownloadOpen = false">
                <button @click="isDownloadOpen = !isDownloadOpen" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition cursor-pointer" title="Pilih format unduhan data resmi (CSV, Excel, GeoJSON)">
                    <i data-lucide="download" class="w-3.5 h-3.5 shrink-0"></i><span>Unduh Data</span>
                    <i data-lucide="chevron-down" class="w-3 h-3 shrink-0 transition-transform" :class="isDownloadOpen ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="isDownloadOpen" x-cloak class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200/90 p-1.5 z-40 animate-in">
                    <div class="px-3 py-1.5 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pilih Format Berkas</div>
                    <a href="/api/v1/datasets/{{ $dataset['slug'] }}/export?format=xlsx-matrix" @click="isDownloadOpen = false" class="w-full text-left px-3 py-2 text-xs rounded-xl hover:bg-emerald-50 flex items-center justify-between text-slate-700 hover:text-emerald-800 transition cursor-pointer">
                        <div class="flex items-center gap-2">
                            <i data-lucide="table" class="w-4 h-4 text-emerald-700 shrink-0"></i>
                            <div><div class="font-bold text-slate-900">Excel Matriks (Gaya BPS)</div><div class="text-[10px] text-slate-500">Siap tempel ke Word, laporan &amp; skripsi</div></div>
                        </div>
                    </a>
                    <a href="/api/v1/datasets/{{ $dataset['slug'] }}/export?format=csv" @click="isDownloadOpen = false" class="w-full text-left px-3 py-2 text-xs rounded-xl hover:bg-slate-50 flex items-center justify-between text-slate-700 hover:text-emerald-700 transition cursor-pointer">
                        <div class="flex items-center gap-2">
                            <i data-lucide="file-text" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                            <div><div class="font-semibold text-slate-900">Format CSV (Tidy Data)</div><div class="text-[10px] text-slate-500">Siap olah di SPSS, R, Python, Stata</div></div>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">.CSV</span>
                    </a>
                    <a href="/api/v1/datasets/{{ $dataset['slug'] }}/export?format=xlsx" @click="isDownloadOpen = false" class="w-full text-left px-3 py-2 text-xs rounded-xl hover:bg-slate-50 flex items-center justify-between text-slate-700 hover:text-blue-700 transition cursor-pointer">
                        <div class="flex items-center gap-2">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-blue-600 shrink-0"></i>
                            <div><div class="font-semibold text-slate-900">Excel Tidy + Metadata SDI</div><div class="text-[10px] text-slate-500">Cocok untuk Pivot Table &amp; analisis</div></div>
                        </div>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200">.XLSX</span>
                    </a>
                    <a href="/api/v1/datasets/{{ $dataset['slug'] }}/export?format=json" @click="isDownloadOpen = false" class="w-full text-left px-3 py-2 text-xs rounded-xl hover:bg-slate-50 flex items-center justify-between text-slate-700 hover:text-indigo-700 transition cursor-pointer">
                        <div class="flex items-center gap-2">
                            <i data-lucide="braces" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                            <div><div class="font-semibold text-slate-900">Format JSON</div><div class="text-[10px] text-slate-500">Integrasi aplikasi &amp; skrip analitik</div></div>
                        </div>
                        <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200">.JSON</span>
                    </a>
                    <a :href="`/api/v1/datasets/{{ $dataset['slug'] }}/export?format=geojson&year=${mapYear || latestKabYear}`" @click="isDownloadOpen = false" class="w-full text-left px-3 py-2 text-xs rounded-xl hover:bg-slate-50 flex items-center justify-between text-slate-700 hover:text-sky-700 transition cursor-pointer">
                        <div class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4 text-sky-600 shrink-0"></i>
                            <div><div class="font-semibold text-slate-900">Format GeoJSON (<span x-text="mapYear || latestKabYear"></span>)</div><div class="text-[10px] text-slate-500">Peta 14 Kab/Kota (QGIS/ArcGIS)</div></div>
                        </div>
                        <span class="text-[10px] font-bold text-sky-700 bg-sky-50 px-1.5 py-0.5 rounded border border-sky-200">.GEOJSON</span>
                    </a>
                </div>
            </div>
            <button @click="isCitationOpen = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 rounded-xl text-xs font-semibold shadow-2xs transition cursor-pointer" title="Salin sitasi resmi (APA, IEEE, BibTeX, SDI)">
                <i data-lucide="quote" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i><span>Kutip</span>
            </button>
            <button @click="isApiModalOpen = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 rounded-xl text-xs font-semibold shadow-2xs transition cursor-pointer" title="Lihat endpoint API &amp; contoh kode Python, R, cURL">
                <i data-lucide="code-2" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i><span>API</span>
            </button>
            <button @click="copyShareUrl()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 rounded-xl text-xs font-semibold shadow-2xs transition cursor-pointer" title="Salin tautan dengan posisi tab &amp; filter saat ini">
                <i data-lucide="share-2" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i><span x-text="shareCopied ? 'Tersalin!' : 'Bagikan'"></span>
            </button>
            <button @click="isInfographicOpen = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 rounded-xl text-xs font-semibold shadow-2xs transition cursor-pointer" title="Buat Kartu Infografis Siap Bagikan ke Media Sosial atau Bahan Rapat">
                <i data-lucide="image" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i><span>Infografis</span>
            </button>
            <button @click="isReportModalOpen = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-200/90 hover:border-rose-200 rounded-xl text-xs font-semibold shadow-2xs transition cursor-pointer" title="Laporkan koreksi angka atau ajukan pertanyaan terkait dataset ini">
                <i data-lucide="flag" class="w-3.5 h-3.5 text-rose-500 shrink-0"></i><span class="hidden sm:inline">Koreksi</span>
            </button>
            <button @click="isPresenterMode = !isPresenterMode" :class="isPresenterMode ? 'bg-emerald-600 text-white hover:bg-emerald-500 shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 shadow-2xs'" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer" title="Tampilan layar penuh untuk presentasi rapat">
                <i data-lucide="minimize-2" class="w-3.5 h-3.5 shrink-0" x-show="isPresenterMode"></i>
                <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-indigo-600 shrink-0" x-show="!isPresenterMode"></i>
                <span x-text="isPresenterMode ? 'Keluar' : 'Paparan'"></span>
            </button>
        </div>
    </div>

    {{-- Dataset Header --}}
    <div class="p-4 sm:p-6 rounded-3xl border mb-8 transition-colors" :class="isPresenterMode ? 'bg-slate-800/80 border-slate-700' : 'bg-white border-slate-200/90 shadow-xs'">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">{{ $dataset['topic']['name'] }}</span>
            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200/80">Frekuensi: <span class="font-semibold text-slate-900">{{ strtoupper($dataset['frequency']) }}</span></span>
            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200/80">Satuan: <span class="font-semibold text-slate-900">{{ $dataset['unit'] }}</span></span>
            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200/80">Polaritas: <span class="font-semibold text-slate-900">{{ $dataset['polarity'] === 'positive' ? 'Positif (Naik = Membaik)' : ($dataset['polarity'] === 'negative' ? 'Negatif (Turun = Membaik)' : 'Netral') }}</span></span>
            @if (! empty($dataset['quality']))
                <x-quality-badge :quality="$dataset['quality']" />
            @endif
        </div>
        <h1 class="text-xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight mb-2 break-words" :class="isPresenterMode ? 'text-white' : 'text-slate-900'">{{ $dataset['title'] }}</h1>
        <p class="text-sm max-w-4xl leading-relaxed mb-4" :class="isPresenterMode ? 'text-slate-300' : 'text-slate-600'">{{ $dataset['description'] }}</p>
        <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-xs pt-4 border-t" :class="isPresenterMode ? 'border-slate-700 text-slate-400' : 'border-slate-100 text-slate-500'">
            <div class="flex items-center gap-1.5">
                <i data-lucide="building-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span class="break-words">Produsen: <strong>{{ $dataset['organization']['name'] }}</strong></span>
            </div>
            <div class="flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span>Deret Waktu: <strong><span x-text="availableYears[0]"></span> s.d. <span x-text="latestYear"></span></strong></span>
            </div>
            <div class="flex items-center gap-1.5">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span>Standar SDI Perpres 39/2019</span>
            </div>
        </div>
    </div>

    @if (! $isMetadataOnly)
    {{-- 4 Scorecards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-8">
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider line-clamp-1">Capaian Kalbar (<span x-text="latestYear"></span>)</div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 mt-2">
                    <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                        @if ($hasProvisional)<span class="mr-1 text-amber-600" title="Data sementara (provisional)">**</span>@endif
                        {{ format_number($dataset['latestRecord']['value'] ?? null, 2) }}
                        <span class="ml-1 text-[11px] sm:text-xs font-normal text-slate-500 font-sans">{{ $dataset['unit'] }}</span>
                    </div>
                    <x-delta-badge :value="$dataset['deltaYoY'] ?? null" :polarity="$dataset['polarity']" period-label="YoY" />
                </div>
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-600 truncate">Rata-rata agregat seluruh wilayah</div>
        </div>
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider line-clamp-1">Wilayah Tertinggi (<span x-text="latestKabYear"></span>)</div>
                <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums mt-2">
                    @if ($hasProvisional)<span class="mr-1 text-amber-600">**</span>@endif
                    <span x-text="fmtNumber(highestRegion?.value, 2)">-</span>
                    <span class="ml-1 text-[11px] sm:text-xs font-normal text-slate-500 font-sans">{{ $dataset['unit'] }}</span>
                </div>
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-600 truncate" x-text="highestRegion?.region_name || '-'"></div>
        </div>
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider line-clamp-1">Wilayah Terendah (<span x-text="latestKabYear"></span>)</div>
                <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums mt-2">
                    @if ($hasProvisional)<span class="mr-1 text-amber-600">**</span>@endif
                    <span x-text="fmtNumber(lowestRegion?.value, 2)">-</span>
                    <span class="ml-1 text-[11px] sm:text-xs font-normal text-slate-500 font-sans">{{ $dataset['unit'] }}</span>
                </div>
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-600 truncate" x-text="lowestRegion?.region_name || '-'"></div>
        </div>
        <div class="p-3.5 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider line-clamp-1">Kesenjangan Antar-Daerah</div>
                <div class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums mt-2">
                    @if ($hasProvisional)<span class="mr-1 text-amber-600">**</span>@endif
                    <span x-text="fmtNumber(disparityGap, 2)">-</span>
                    <span class="ml-1 text-[11px] sm:text-xs font-normal text-slate-500 font-sans">{{ $dataset['unit'] }}</span>
                </div>
            </div>
            <div class="mt-2 text-[10px] sm:text-[11px] text-slate-600 truncate">Selisih nilai tertinggi vs terendah</div>
        </div>
    </div>

    {{-- Smart Storytelling Box --}}
    <div class="bg-slate-900 text-white rounded-2xl p-6 sm:p-8 mb-8 border border-slate-800 shadow-md relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex items-center gap-2">
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20"><i data-lucide="file-text" class="w-5 h-5 text-emerald-400"></i></span>
                <div>
                    <h3 class="font-extrabold text-white text-base">Ringkasan Analisis Data</h3>
                    <span class="text-[11px] text-slate-300">Telaah indikator makro berbasis data deret waktu resmi Provinsi Kalimantan Barat</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center p-1 bg-slate-950/70 rounded-xl border border-slate-700/60 text-xs">
                    <button @click="changeTone('executive')" :disabled="isGeneratingNarrative" :class="tone === 'executive' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'" class="px-2.5 py-1 rounded-lg font-bold transition cursor-pointer" title="Ringkasan strategis untuk pimpinan daerah dan pengambil kebijakan">Eksekutif</button>
                    <button @click="changeTone('public')" :disabled="isGeneratingNarrative" :class="tone === 'public' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'" class="px-2.5 py-1 rounded-lg font-bold transition cursor-pointer" title="Penjelasan sederhana dan mudah dipahami masyarakat umum">Warga</button>
                    <button @click="changeTone('journalist')" :disabled="isGeneratingNarrative" :class="tone === 'journalist' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'" class="px-2.5 py-1 rounded-lg font-bold transition cursor-pointer" title="Format rilis berita untuk media dan publikasi">Media</button>
                </div>
                <button @click="toggleSpeech()" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                    <i data-lucide="volume-x" class="w-4 h-4 text-rose-300 animate-pulse" x-show="isSpeaking"></i>
                    <i data-lucide="volume-2" class="w-4 h-4" x-show="!isSpeaking"></i>
                    <span x-text="isSpeaking ? 'Hentikan Suara' : 'Dengarkan'"></span>
                </button>
            </div>
        </div>
        <div x-show="isGeneratingNarrative" class="py-6 text-center text-xs text-indigo-300 animate-pulse">Menyusun narasi analitis dengan perspektif <span x-text="tone.toUpperCase()"></span>...</div>
        <div x-show="!isGeneratingNarrative">
            <div class="text-lg font-bold text-emerald-300 mb-2 leading-snug" x-text="'“' + (activeNarrative?.headline || '') + '”'">{{ $narratives['executive']['headline'] }}</div>
            <p class="text-slate-200 text-sm leading-relaxed max-w-4xl whitespace-pre-line" x-text="activeNarrative?.narrative_body || ''">{{ $narratives['executive']['narrative_body'] }}</p>
        </div>
    </div>

    {{-- Category Switcher --}}
    <div x-show="hasCategories" x-cloak class="mb-6 flex flex-wrap items-center gap-2 p-3 bg-white rounded-2xl border border-slate-200/90 shadow-xs">
        <span class="text-xs font-bold text-slate-700 px-2">Rincian Indikator:</span>
        <template x-for="cat in categories" :key="cat.id">
            <button @click="changeCategory(cat.code)" :class="selectedCategoryCode === cat.code ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700'" class="px-3 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer" x-text="cat.name"></button>
        </template>
    </div>

    {{-- Tabs --}}
    <div class="flex border-b border-slate-200 mb-6 gap-2 overflow-x-auto pb-1 text-xs sm:text-sm font-semibold text-slate-600 max-w-full">
        <button @click="activeTab = 'table'" :class="activeTab === 'table' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="table" class="w-4 h-4 shrink-0"></i><span>Tabel Statistik</span></button>
        <button x-show="presentation.show_chart" @click="activeTab = 'chart'" :class="activeTab === 'chart' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="line-chart" class="w-4 h-4 shrink-0"></i><span>Grafik Tren &amp; Komposisi</span></button>
        <button x-show="presentation.show_ranking" @click="activeTab = 'ranking'" :class="activeTab === 'ranking' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="trophy" class="w-4 h-4 shrink-0"></i><span>Peringkat 14 Daerah</span></button>
        <button x-show="presentation.show_map" @click="activeTab = 'map'" :class="activeTab === 'map' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="map" class="w-4 h-4 shrink-0"></i><span>Peta Tematik Spasial</span></button>
        <button x-show="presentation.show_compare" @click="activeTab = 'compare'" :class="activeTab === 'compare' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="git-compare" class="w-4 h-4 shrink-0"></i><span>Perbandingan Antar-Daerah</span></button>
        <button @click="activeTab = 'sdi'" :class="activeTab === 'sdi' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'hover:bg-slate-100 text-slate-700'" class="py-2.5 sm:py-3 px-3 sm:px-4 rounded-xl transition flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap"><i data-lucide="file-text" class="w-4 h-4 shrink-0"></i><span>Metadata SDI &amp; Panduan Baca</span></button>
    </div>

    {{-- TAB 1: CHART --}}
    <div x-show="activeTab === 'chart'" class="space-y-4 animate-in">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div x-show="hasCategories" class="inline-flex bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                <button @click="chartSubView = 'trend'" :class="chartSubView === 'trend' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer flex items-center gap-1.5"><i data-lucide="line-chart" class="w-3.5 h-3.5"></i><span>Tren Deret Waktu</span></button>
                <button @click="chartSubView = 'composition'" :class="chartSubView === 'composition' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer flex items-center gap-1.5"><i data-lucide="layers" class="w-3.5 h-3.5"></i><span>Komposisi Kategori (Stacked Bar)</span></button>
            </div>
            <button type="button" @click="downloadChartPNG(chartSubView === 'composition' && hasCategories ? 'detailCompositionChart' : 'detailTrendChart', chartSubView === 'composition' ? 'komposisi' : 'tren')" class="ml-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
                <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i><span>Simpan Grafik (PNG)</span>
            </button>
        </div>
        <div x-show="chartSubView === 'trend' || !hasCategories" class="w-full bg-white rounded-2xl p-3 sm:p-4 border border-slate-200/90 shadow-xs" role="img" aria-label="Grafik tren {{ $dataset['unit'] }}">
            <div id="detailTrendChart" class="w-full h-[280px] sm:h-[380px]"></div>
        </div>
        <div x-show="hasCategories && chartSubView === 'composition'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2"><i data-lucide="layers" class="w-4 h-4 text-emerald-700"></i><span>Grafik Komposisi Kategori Indikator</span></h4>
                    <p class="text-xs text-slate-500">Perbandingan proporsi kategori indikator dari tahun ke tahun</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>
                        <select x-model="compositionRegion" class="bg-transparent font-bold text-slate-800 outline-none cursor-pointer">
                            <template x-for="r in distinctRegions" :key="r.code"><option :value="r.code" x-text="r.name"></option></template>
                        </select>
                    </div>
                    <div class="flex items-center bg-slate-100 p-1 rounded-xl">
                        <button @click="compositionMode = 'stacked'" :class="compositionMode === 'stacked' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer">Grafik Bertumpuk (Total)</button>
                        <button @click="compositionMode = 'grouped'" :class="compositionMode === 'grouped' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer">Grafik Berdampingan</button>
                    </div>
                </div>
            </div>
            <div id="detailCompositionChart" style="width: 100%; height: 400px"></div>
        </div>
    </div>

    {{-- TAB 2: RANKING --}}
    <div x-show="activeTab === 'ranking'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs space-y-8 animate-in">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <div class="p-2 bg-emerald-100/70 text-emerald-800 rounded-xl"><i data-lucide="trophy" class="w-5 h-5 text-emerald-700"></i></div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Peringkat &amp; Disparitas 14 Kabupaten/Kota</h3>
                    <p class="text-xs text-slate-500">Perbandingan capaian wilayah terhadap rata-rata Provinsi Kalimantan Barat</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i><span class="text-slate-500 font-medium">Tahun:</span>
                    <select x-model.number="rankingYear" class="bg-transparent font-bold text-slate-800 outline-none cursor-pointer">
                        <template x-for="yr in availableYears" :key="yr"><option :value="yr" x-text="yr"></option></template>
                    </select>
                </div>
                <div x-show="hasCategories" class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                    <span class="text-slate-500 font-medium">Kategori:</span>
                    <select x-model="rankingCategory" class="bg-transparent font-bold text-slate-800 outline-none cursor-pointer">
                        <template x-for="c in categories" :key="c.id"><option :value="c.code" x-text="c.code + ' - ' + c.name"></option></template>
                    </select>
                </div>
                <button @click="rankingSort = rankingSort === 'best_first' ? 'worst_first' : 'best_first'" class="flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition cursor-pointer">
                    <i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i>
                    <span x-text="rankingSort === 'best_first' ? 'Urutan: Capaian Terbaik (#1)' : 'Urutan: Perlu Perhatian Terlebih Dahulu'"></span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 space-y-1">
                <div class="flex items-center justify-between text-emerald-800">
                    <span class="text-[11px] font-bold uppercase tracking-wider" x-text="dataset.polarity === 'negative' ? 'Capaian Terendah (Terbaik)' : 'Capaian Tertinggi (#1)'"></span>
                    <i data-lucide="medal" class="w-4 h-4 text-emerald-700"></i>
                </div>
                <div class="text-lg font-black text-slate-900 tracking-tight" x-text="rankingSummary.best?.regionName || '-'"></div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-emerald-800 tabular-nums" x-text="fmtNumber(rankingSummary.best?.value, 2)"></span>
                    <span class="text-xs font-semibold text-emerald-700">{{ $dataset['unit'] }}</span>
                </div>
                <div class="text-[11px] font-semibold text-emerald-700 mt-1" x-text="rankingSummary.best ? (rankingSummary.best.diffPct !== 0 ? Math.abs(rankingSummary.best.diffPct).toFixed(1) + '% ' + (rankingSummary.best.diffVal > 0 ? 'di atas' : 'di bawah') + ' rata-rata provinsi' : 'Setara rata-rata Kalbar') : '-'"></div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-900 text-white space-y-1 relative overflow-hidden shadow-xs">
                <div class="flex items-center justify-between text-slate-300">
                    <span class="text-[11px] font-bold uppercase tracking-wider">Rerata Provinsi Kalbar</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-semibold tabular-nums border border-slate-700 text-emerald-400">6100</span>
                </div>
                <div class="text-lg font-bold text-slate-100">Kalimantan Barat</div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-white tabular-nums" x-text="fmtNumber(rankingBenchmark, 2)"></span>
                    <span class="text-xs font-semibold text-slate-300">{{ $dataset['unit'] }}</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1"><span x-text="rankingSummary.superiorCount"></span> dari 14 daerah mencatatkan hasil di atas rata-rata provinsi</div>
            </div>
            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/80 space-y-1">
                <div class="flex items-center justify-between text-amber-900">
                    <span class="text-[11px] font-bold uppercase tracking-wider" x-text="dataset.polarity === 'negative' ? 'Capaian Tertinggi (Perlu Perhatian)' : 'Perlu Peningkatan'"></span>
                    <i data-lucide="alert-circle" class="w-4 h-4 text-amber-700"></i>
                </div>
                <div class="text-lg font-black text-slate-900 tracking-tight" x-text="rankingSummary.worst?.regionName || '-'"></div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-amber-900 tabular-nums" x-text="fmtNumber(rankingSummary.worst?.value, 2)"></span>
                    <span class="text-xs font-semibold text-amber-800">{{ $dataset['unit'] }}</span>
                </div>
                <div class="text-[11px] font-semibold text-amber-800 mt-1" x-text="rankingSummary.worst ? (rankingSummary.worst.diffPct !== 0 ? Math.abs(rankingSummary.worst.diffPct).toFixed(1) + '% selisih terhadap rata-rata provinsi' : 'Setara provinsi') : '-'"></div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="flex items-center justify-between text-slate-600">
                    <span class="text-[11px] font-bold uppercase tracking-wider">Rentang Selisih Antardaerah</span>
                    <i data-lucide="arrow-up-down" class="w-4 h-4 text-slate-500"></i>
                </div>
                <div class="text-lg font-black text-slate-900 tracking-tight">Rentang Selisih Antardaerah</div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-slate-900 tabular-nums" x-text="fmtNumber(rankingSummary.disparityAbs, 2)"></span>
                    <span class="text-xs font-semibold text-slate-600">{{ $dataset['unit'] }}</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1">Rasio kesenjangan: <strong x-text="Number(rankingSummary.disparityRatio).toFixed(2) + 'x'"></strong> lipat</div>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full bg-emerald-600"></div>
                <span class="font-bold text-slate-900">Garis Tolok Ukur: Rata-Rata Provinsi Kalbar (<span x-text="fmtNumber(rankingBenchmark, 2)"></span> {{ $dataset['unit'] }})</span>
            </div>
            <div class="flex items-center gap-4 text-slate-600">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span><span>Di Atas Rata-Rata</span></span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span><span>Di Bawah Rata-Rata</span></span>
            </div>
        </div>

        <div class="space-y-3">
            <template x-for="(item, idx) in rankedData" :key="item.region_code">
                <div class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-emerald-300 hover:bg-slate-50/60 transition duration-150 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 md:w-1/3 shrink-0">
                        <div class="w-8 h-8 rounded-xl border flex items-center justify-center font-black text-xs shrink-0"
                             :class="rankingSort === 'best_first' && idx === 0 ? 'bg-amber-100 text-amber-900 border-amber-300 shadow-xs' : (rankingSort === 'best_first' && idx === 1 ? 'bg-slate-200 text-slate-800 border-slate-300' : (rankingSort === 'best_first' && idx === 2 ? 'bg-orange-100 text-orange-900 border-orange-300' : 'bg-slate-100 text-slate-700 border-slate-200'))"
                             x-text="'#' + (idx + 1)"></div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-sm text-slate-900" x-text="item.regionName"></span>
                                <span class="text-[10px] font-medium tabular-nums text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded" x-text="item.region_code"></span>
                            </div>
                            <div class="flex items-center gap-2 mt-0.5 text-[11px]">
                                <span class="font-semibold" :class="item.isSuperior ? 'text-emerald-700' : 'text-rose-600'" x-text="item.isSuperior ? 'Di Atas Rata-Rata' : 'Di Bawah Rata-Rata'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="md:w-5/12 grow">
                        <div class="flex items-center justify-between text-[11px] mb-1 text-slate-500 font-medium tabular-nums">
                            <span>0</span>
                            <span>Rerata Kalbar (<span x-text="fmtNumber(rankingBenchmark, 1)"></span>)</span>
                            <span x-text="fmtNumber(rankingMax, 1)"></span>
                        </div>
                        <div class="relative w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500" :class="item.isSuperior ? 'bg-emerald-600' : (dataset.polarity === 'negative' ? 'bg-rose-500' : 'bg-amber-500')" :style="`width: ${rankBarWidth(item.value)}%`"></div>
                            <div class="absolute top-0 bottom-0 w-0.5 bg-slate-900 z-10" :style="`left: ${rankingMarkerPercent}%`"></div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between md:justify-end gap-4 md:w-1/4 shrink-0">
                        <div class="text-right">
                            <div class="text-sm font-black text-slate-900 tabular-nums">
                                <span x-text="fmtNumber(item.value, 2)"></span>
                                <span class="text-xs font-normal text-slate-500">{{ $dataset['unit'] }}</span>
                            </div>
                            <div class="flex items-center justify-end gap-1 text-[11px]">
                                <span class="font-bold tabular-nums" :class="item.isSuperior ? 'text-emerald-700' : 'text-rose-600'" x-text="rankDiffLabel(item.diffPct)"></span>
                                <span class="text-slate-400 text-[10px]">vs Kalbar</span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- TAB 3: MAP --}}
    <div x-show="activeTab === 'map'" x-cloak class="space-y-4 animate-in">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 pb-4 border-b border-slate-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-sm font-bold text-slate-900">Peta Tematik Spasial Kalimantan Barat</h4>
                        <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">14 Kab/Kota</span>
                        <a href="/maps/kalbar-kabkota.geojson" download="kalbar-kabkota.geojson" class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2 py-0.5 rounded-full border border-emerald-200 transition">🗺️ Unduh Peta (GeoJSON)</a>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Peta batas wilayah resmi 14 kabupaten/kota di Kalimantan Barat. Arahkan kursor atau klik wilayah untuk melihat rincian capaian data.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                    <button @click="showCapitals = !showCapitals" :class="showCapitals ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer" title="Tampilkan pin ibukota kabupaten/kota">📍 Ibu Kota</button>
                    <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl overflow-x-auto max-w-full thin-scroll">
                        <span class="text-xs font-semibold text-slate-500 px-2 shrink-0">Tahun:</span>
                        <template x-for="y in availableKabYears" :key="y">
                            <button @click="mapYear = y" :class="mapYear === y ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums transition cursor-pointer shrink-0" x-text="y"></button>
                        </template>
                    </div>
                </div>
            </div>

            <div class="relative w-full aspect-[16/11] bg-slate-50/50 rounded-xl overflow-hidden border border-slate-100 flex items-center justify-center p-2">
                <svg viewBox="20 15 640 590" class="w-full h-full max-h-[500px]" preserveAspectRatio="xMidYMid meet">
                    @foreach ($svgPaths as $r)
                        <g>
                            <path d="{{ $r['d'] }}" :fill="mapFill('{{ $r['code'] }}')" stroke="#ffffff" stroke-width="1.2" stroke-linejoin="round" class="transition-all duration-200 cursor-pointer hover:opacity-85" @mouseenter="enterRegion({ code: '{{ $r['code'] }}', name: {{ js_json($r['name']) }}, capitalCity: {{ js_json($r['capitalCity'] ?? '') }} })" @mouseleave="mapHover = null"></path>
                            <text x="{{ $r['labelX'] }}" y="{{ $r['labelY'] }}" text-anchor="middle" class="text-[10px] font-bold fill-slate-800 pointer-events-none select-none">{{ str_replace(['Kab. ', 'Kota '], '', $r['name']) }}</text>
                            <g x-show="showCapitals" x-cloak class="pointer-events-none">
                                <circle cx="{{ $r['labelX'] }}" cy="{{ $r['labelY'] - 14 }}" r="4" fill="#0f172a" stroke="#38bdf8" stroke-width="1.5"></circle>
                                <circle cx="{{ $r['labelX'] }}" cy="{{ $r['labelY'] - 14 }}" r="1.5" fill="#ffffff"></circle>
                                <text x="{{ $r['labelX'] }}" y="{{ $r['labelY'] + 11 }}" text-anchor="middle" class="text-[8.5px] font-bold fill-sky-950 select-none">{{ $r['capitalCity'] }}</text>
                            </g>
                        </g>
                    @endforeach
                </svg>

                <div x-show="mapHover" x-cloak class="absolute top-4 left-4 bg-slate-900/95 text-white backdrop-blur-xs p-3.5 rounded-xl shadow-xl text-xs z-20 border border-slate-700 min-w-[210px]">
                    <div class="font-bold text-emerald-300 text-sm" x-text="mapHover?.name"></div>
                    <div class="text-[11px] text-sky-300 flex items-center gap-1 mt-0.5" x-show="mapHover?.capital"><span>📍 Ibu Kota:</span><span class="font-semibold" x-text="mapHover?.capital"></span></div>
                    <div class="text-slate-300 font-medium tabular-nums mt-2">Capaian (<span x-text="mapYear"></span>): <strong class="text-white text-base" x-text="fmtNumber(mapHover?.value, 2)"></strong> <span class="text-[11px] text-slate-300">{{ $dataset['unit'] }}</span></div>
                    <div class="text-[10px] text-slate-400 mt-1 flex items-center justify-between border-t border-slate-800 pt-1.5">
                        <span>Kode BPS: <span x-text="mapHover?.code"></span></span>
                    </div>
                </div>

                <div class="absolute bottom-3 right-3 bg-white/95 backdrop-blur-xs p-2.5 rounded-xl border border-slate-200 shadow-sm text-[10px] z-10 flex flex-col gap-1.5">
                    <div class="font-bold text-slate-700">Legenda Gradasi ({{ $dataset['unit'] }}):</div>
                    <div class="flex items-center gap-1.5"><div class="w-3.5 h-3.5 rounded bg-emerald-200 border border-slate-200"></div><span class="text-slate-600">Rendah (<span x-text="fmtNumber(mapMin, 1)"></span>)</span></div>
                    <div class="flex items-center gap-1.5"><div class="w-3.5 h-3.5 rounded bg-emerald-500 border border-slate-200"></div><span class="text-slate-600">Sedang</span></div>
                    <div class="flex items-center gap-1.5"><div class="w-3.5 h-3.5 rounded bg-emerald-700 border border-slate-200"></div><span class="text-slate-600">Tinggi (<span x-text="fmtNumber(mapMax, 1)"></span>)</span></div>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-r from-sky-950 via-slate-900 to-indigo-950 text-white p-5 rounded-2xl border border-sky-800/60 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-300 font-mono text-[10px] font-bold border border-sky-400/30">DATA SPASIAL TERSEDIA</span>
                    <h4 class="text-sm font-bold text-white">Unduh Data Spasial Wilayah (GeoJSON)</h4>
                </div>
                <p class="text-xs text-sky-200/80 leading-relaxed max-w-2xl">Unduh file batas wilayah 14 kabupaten/kota di Kalimantan Barat dengan data capaian {{ $dataset['title'] }} tahun <span x-text="mapYear || latestKabYear"></span> untuk pemetaan dan analisis geospasial.</p>
            </div>
            <a :href="`/api/v1/datasets/{{ $dataset['slug'] }}/export?format=geojson&year=${mapYear || latestKabYear}`" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-sky-500 hover:bg-sky-400 text-slate-950 rounded-xl text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap self-start sm:self-auto">
                <i data-lucide="download" class="w-4 h-4"></i><span>Unduh GeoJSON (<span x-text="mapYear || latestKabYear"></span>)</span>
            </a>
        </div>
    </div>

    {{-- TAB 4: COMPARE (MULTI-REGION 2-5 DAERAH) --}}
    <div x-show="activeTab === 'compare'" x-cloak class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-xs space-y-5 animate-in">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Perbandingan Antar-Daerah (Hingga 5 Wilayah)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih 2 hingga 5 kabupaten/kota (atau Provinsi Kalbar) untuk membandingkan tren perkembangan dari tahun ke tahun.</p>
            </div>
            <button type="button" @click="downloadChartPNG('detailCompareChart', 'perbandingan')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer self-start sm:self-auto">
                <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i><span>Simpan Grafik (PNG)</span>
            </button>
        </div>
        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <template x-for="(code, idx) in compareRegions" :key="code">
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-800 shadow-2xs">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background-color: ${comparePalette[idx % comparePalette.length]}`"></span>
                        <span x-text="regionNameByCode(code)"></span>
                        <button type="button" x-show="compareRegions.length > 1" @click="removeCompareRegion(code)" class="text-slate-400 hover:text-rose-600 transition cursor-pointer" title="Hapus wilayah">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </span>
                </template>
            </div>
            <div class="flex flex-wrap items-center gap-2 pt-1" x-show="compareRegions.length < 5">
                <select x-model="compareAddCode" class="w-full sm:w-auto max-w-full p-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600">
                    <option value="">+ Tambah wilayah untuk dibandingkan...</option>
                    <template x-for="r in distinctRegions.filter(r => !compareRegions.includes(r.code))" :key="r.code">
                        <option :value="r.code" x-text="r.code + ' - ' + r.name"></option>
                    </template>
                </select>
                <button type="button" @click="addCompareRegion()" :disabled="!compareAddCode" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-xs font-bold transition cursor-pointer">
                    Tambah Wilayah
                </button>
                <span class="text-[11px] text-slate-500 ml-auto"><span x-text="compareRegions.length"></span>/5 wilayah dipilih</span>
            </div>
        </div>
        <div class="w-full bg-white rounded-2xl border border-slate-200/90 shadow-xs p-2">
            <div id="detailCompareChart" class="w-full h-[280px] sm:h-[340px]"></div>
        </div>
    </div>

    {{-- TAB 5: TABLE (BPS MATRIX + TIDY DATA) --}}
    <div x-show="activeTab === 'table'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 p-4 sm:p-6 lg:p-8 shadow-xs space-y-5 sm:space-y-6 animate-in">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="p-2 bg-emerald-100/70 text-emerald-800 rounded-xl"><i data-lucide="table" class="w-5 h-5 text-emerald-700"></i></div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tabel Statistik — {{ $dataset['title'] }}</h3>
                    <p class="text-xs text-slate-500">Tampilan matriks siap baca gaya BPS (baris &times; kolom) atau beralih ke data mentah Tidy Data untuk analisis lanjutan.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button @click="tableSubView = 'matrix'" :class="tableSubView === 'matrix' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Tabel Matriks (BPS)</button>
                    <button @click="tableSubView = 'tidy'" :class="tableSubView === 'tidy' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Data Mentah (Tidy)</button>
                </div>
                <button x-show="tableSubView === 'matrix'" @click="copyMatrixTable()" class="flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold transition cursor-pointer shadow-2xs"><i data-lucide="copy" class="w-3.5 h-3.5 text-emerald-600"></i><span x-text="matrixCopied ? 'Tabel Tersalin!' : 'Salin Tabel'"></span></button>
                <button @click="exportMatrixXLSX()" class="flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"><i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i><span>Excel Matriks</span></button>
                <button x-show="tableSubView === 'tidy'" @click="exportTableCSV()" class="flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"><i data-lucide="download" class="w-3.5 h-3.5"></i><span>CSV Tidy (<span x-text="tableFiltered.length"></span>)</span></button>
            </div>
        </div>

        {{-- SUB-VIEW A: BPS MATRIX TABLE --}}
        <div x-show="tableSubView === 'matrix'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 bg-slate-50 p-3 rounded-2xl border border-slate-200/80 text-xs">
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <div class="relative w-full sm:w-48">
                        <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-2.5 text-slate-400"></i>
                        <input type="text" x-model="matrixSearch" placeholder="Cari wilayah / baris..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 outline-none focus:border-emerald-600">
                    </div>
                    <select x-model="matrixLayout" class="w-full sm:w-auto max-w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 outline-none focus:border-emerald-600 cursor-pointer">
                        <option value="region_by_year">Pola: Wilayah &times; Tahun</option>
                        <option value="region_by_category" x-show="hasCategories">Pola: Wilayah &times; Kategori</option>
                        <option value="category_by_year" x-show="hasCategories">Pola: Kategori &times; Tahun</option>
                    </select>
                    <select x-show="matrixLayout === 'region_by_category'" x-model.number="matrixYear" class="w-full sm:w-auto max-w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 outline-none focus:border-emerald-600 cursor-pointer">
                        <template x-for="yr in availableYears" :key="yr"><option :value="yr" x-text="'Tahun ' + yr"></option></template>
                    </select>
                    <select x-model="matrixSort" class="w-full sm:w-auto max-w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 outline-none focus:border-emerald-600 cursor-pointer">
                        <option value="bps_code">Urut: Kode BPS</option>
                        <option value="name_asc">Urut: Nama (A–Z)</option>
                        <option value="latest_desc">Urut: Nilai Tertinggi</option>
                        <option value="latest_asc">Urut: Nilai Terendah</option>
                    </select>
                </div>
                <div class="text-[11px] text-slate-500 font-medium">
                    Satuan: <strong class="text-emerald-800">{{ $dataset['unit'] }}</strong>
                </div>
            </div>

            <div class="sm:hidden flex items-center justify-between text-[11px] text-slate-500 px-1">
                <span>Geser tabel ke samping untuk melihat seluruh tahun</span>
                <span class="font-semibold text-emerald-700">→</span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 shadow-2xs thin-scroll">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900 text-white text-[11px] uppercase tracking-wider">
                            <th class="py-3 px-3 sm:px-4 text-left sticky left-0 bg-slate-900 z-10 min-w-[140px] max-w-[165px] sm:min-w-[210px] sm:max-w-none border-r border-slate-700" x-text="matrixModel.rowHeader"></th>
                            <template x-for="col in matrixModel.columns" :key="col.key">
                                <th class="py-3 px-3 sm:px-4 text-right whitespace-nowrap tabular-nums font-bold" x-text="col.label"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="matrixModel.rows.length === 0">
                            <tr><td :colspan="matrixModel.columns.length + 1" class="py-10 text-center text-slate-400">Tidak ada baris yang cocok dengan pencarian.</td></tr>
                        </template>
                        <template x-for="row in matrixModel.rows" :key="row.key">
                            <tr :class="row.isProvince ? 'bg-emerald-50/90 font-extrabold text-emerald-950 border-t-2 border-emerald-300' : 'hover:bg-slate-50/90 text-slate-800'">
                                <td class="py-2.5 px-3 sm:px-4 sticky left-0 z-10 border-r border-slate-200/80 max-w-[165px] sm:max-w-none truncate sm:whitespace-nowrap" :class="row.isProvince ? 'bg-emerald-50 font-extrabold text-emerald-950' : 'bg-white font-semibold text-slate-800'" :title="row.code + ' ' + row.label">
                                    <span class="font-mono text-[10px] text-slate-400 mr-1 hidden sm:inline" x-text="row.code"></span>
                                    <span x-text="row.label"></span>
                                </td>
                                <template x-for="col in matrixModel.columns" :key="col.key">
                                    <td class="py-2.5 px-4 text-right tabular-nums whitespace-nowrap" :class="row.cells[col.key]?.value === null ? 'text-slate-300' : (row.isProvince ? 'font-extrabold text-emerald-950' : 'font-medium text-slate-900')">
                                        <span x-text="row.cells[col.key]?.display ?? '-'"></span>
                                        <span x-show="row.cells[col.key]?.provisional" class="text-amber-600 font-bold ml-0.5" title="Angka sementara (provisional)">**</span>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-500 px-1">
                <div>
                    <span>Keterangan: <strong class="text-slate-700">-</strong> data tidak tersedia &bull; <strong class="text-amber-600">**</strong> angka sementara (provisional).</span>
                    <span x-show="presentation.footnote" class="block sm:inline sm:ml-2 text-slate-700 font-medium" x-text="'Catatan: ' + presentation.footnote"></span>
                </div>
                <span class="text-slate-400">Sumber: {{ $dataset['organization']['name'] ?? '-' }}</span>
            </div>
        </div>

        {{-- SUB-VIEW B: TIDY DATA TABLE --}}
        <div x-show="tableSubView === 'tidy'" x-cloak class="space-y-6">
        <div class="flex flex-wrap items-center justify-end gap-2">
            <button x-show="tableIsFiltered" x-cloak @click="resetTableFilters()" class="flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl text-xs font-semibold transition cursor-pointer border border-rose-200"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i><span>Reset Filter</span></button>
            <button @click="exportTableGeoJSON()" class="flex items-center gap-1.5 px-3 py-2 bg-sky-700 hover:bg-sky-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i><span>GeoJSON</span></button>
            <button @click="exportTableXLSX()" class="flex items-center gap-1.5 px-3.5 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-xs"><i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i><span>Ekspor Excel Tidy</span></button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200 text-xs">
            <div><span class="text-slate-500 text-[10px] font-bold uppercase tracking-wider block">Data Ditampilkan</span><span class="text-base font-black text-slate-900 tabular-nums"><span x-text="tableAggregates.total"></span> <span class="text-xs font-normal text-slate-400">/ <span x-text="tableData.length"></span> baris</span></span></div>
            <div><span class="text-slate-500 text-[10px] font-bold uppercase tracking-wider block">Nilai Rata-Rata</span><span class="text-base font-black text-emerald-800 tabular-nums"><span x-text="fmtNumber(tableAggregates.avg, 2)"></span> <span class="text-xs font-normal text-slate-500">{{ $dataset['unit'] }}</span></span></div>
            <div><span class="text-slate-500 text-[10px] font-bold uppercase tracking-wider block">Nilai Minimum</span><div class="flex items-baseline gap-1"><span class="text-base font-black text-slate-900 tabular-nums" x-text="fmtNumber(tableAggregates.min, 2)"></span><span class="text-[11px] text-slate-500 truncate" x-text="'(' + tableAggregates.minRegion + ')'"></span></div></div>
            <div><span class="text-slate-500 text-[10px] font-bold uppercase tracking-wider block">Nilai Maksimum</span><div class="flex items-baseline gap-1"><span class="text-base font-black text-slate-900 tabular-nums" x-text="fmtNumber(tableAggregates.max, 2)"></span><span class="text-[11px] text-slate-500 truncate" x-text="'(' + tableAggregates.maxRegion + ')'"></span></div></div>
        </div>

        <div class="space-y-3">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-700"><i data-lucide="filter" class="w-3.5 h-3.5 text-emerald-600"></i><span>Saring Data Berdasarkan Kolom:</span></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-3 text-slate-400"></i>
                    <input type="text" x-model="tableSearch" @input="tablePage = 1" placeholder="Cari semua kolom..." class="w-full pl-9 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600">
                </div>
                <select x-model="tableRegion" @change="tablePage = 1" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600 cursor-pointer">
                    <option value="all">Wilayah: Semua Daerah</option>
                    <template x-for="r in tableFilterOptions.regions" :key="r.code"><option :value="r.code" x-text="r.code + ' - ' + r.name"></option></template>
                </select>
                <select x-model="tableYear" @change="tablePage = 1" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600 cursor-pointer">
                    <option value="all">Tahun: Semua Periode</option>
                    <template x-for="y in tableFilterOptions.years" :key="y"><option :value="String(y)" x-text="'Tahun ' + y"></option></template>
                </select>
                <select x-show="hasCategories" x-model="tableCategory" @change="tablePage = 1" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600 cursor-pointer">
                    <option value="all">Kategori: Semua</option>
                    <template x-for="c in tableFilterOptions.categories" :key="c"><option :value="c" x-text="'Kategori ' + c"></option></template>
                </select>
                <select x-model="tableStatus" @change="tablePage = 1" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 outline-none focus:border-emerald-600 cursor-pointer">
                    <option value="all">Status: Semua Status</option>
                    <template x-for="s in tableFilterOptions.statuses" :key="s"><option :value="s" x-text="'Status: ' + s"></option></template>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100/80 text-slate-700 uppercase font-bold tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th @click="toggleTableSort('region_code')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition">Kode BPS</th>
                        <th @click="toggleTableSort('region_name')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition">Nama Wilayah</th>
                        <th @click="toggleTableSort('year')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition">Tahun</th>
                        <th x-show="hasCategories" @click="toggleTableSort('category_display')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition">Kategori</th>
                        <th @click="toggleTableSort('value')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition text-right">Nilai ({{ $dataset['unit'] }})</th>
                        <th @click="toggleTableSort('status_display')" class="p-3.5 select-none cursor-pointer hover:bg-slate-200/70 transition">Status Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="tablePaged.length === 0">
                        <tr><td :colspan="hasCategories ? 6 : 5" class="p-8 text-center text-slate-500 font-medium">Tidak ada rekaman data yang sesuai dengan kombinasi filter Anda.</td></tr>
                    </template>
                    <template x-for="(row, ridx) in tablePaged" :key="row.id || ridx">
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-3.5 font-mono text-slate-500 font-semibold" x-text="row.region_code"></td>
                            <td class="p-3.5 font-bold text-slate-900" x-text="row.region_name"></td>
                            <td class="p-3.5 font-mono text-slate-700" x-text="row.year"></td>
                            <td x-show="hasCategories" class="p-3.5"><span class="font-mono text-emerald-800 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 text-[11px]" x-text="row.category_display"></span></td>
                            <td class="p-3.5 text-right font-mono font-black text-slate-900 tabular-nums" x-text="fmtNumber(Number(row.value), 2)"></td>
                            <td class="p-3.5"><span class="px-2 py-0.5 rounded text-[10px] font-mono uppercase tracking-wider font-bold border" :class="row.status_display.toLowerCase() === 'final' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'" x-text="row.status_display"></span></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 text-xs text-slate-600">
            <div class="flex items-center gap-2">
                <span>Tampilkan:</span>
                <select x-model.number="tablePageSize" @change="tablePageSizeChange()" class="p-1.5 bg-white border border-slate-200 rounded-lg font-bold text-slate-800 cursor-pointer outline-none focus:border-emerald-600">
                    <template x-for="size in [10, 15, 25, 50, 100]" :key="size"><option :value="size" x-text="size + ' baris'"></option></template>
                </select>
                <span class="text-slate-400">|</span>
                <span>Menampilkan <strong x-text="tableFiltered.length > 0 ? (tableSafePage - 1) * tablePageSize + 1 : 0"></strong> - <strong x-text="Math.min(tableSafePage * tablePageSize, tableFiltered.length)"></strong> dari <strong x-text="tableFiltered.length"></strong> data terfilter</span>
            </div>
            <div class="flex items-center gap-1.5">
                <button @click="tableGoPage(1)" :disabled="tableSafePage === 1" class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"><i data-lucide="chevrons-left" class="w-4 h-4"></i></button>
                <button @click="tableGoPage(tableSafePage - 1)" :disabled="tableSafePage === 1" class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
                <span class="px-3 py-1 font-semibold tabular-nums">Hal <span x-text="tableSafePage"></span> / <span x-text="tablePageCount"></span></span>
                <button @click="tableGoPage(tableSafePage + 1)" :disabled="tableSafePage === tablePageCount" class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                <button @click="tableGoPage(tablePageCount)" :disabled="tableSafePage === tablePageCount" class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed transition cursor-pointer"><i data-lucide="chevrons-right" class="w-4 h-4"></i></button>
            </div>
        </div>
        </div>
    </div>

    {{-- TAB 6: SDI --}}
    <div x-show="activeTab === 'sdi'" x-cloak class="space-y-6 animate-in">
        @if ($meta)
            <div class="bg-amber-50/80 border border-amber-200 rounded-3xl p-6 sm:p-8 space-y-3">
                <div class="flex items-center gap-2 text-amber-900 font-extrabold text-base"><i data-lucide="help-circle" class="w-5 h-5 text-amber-600"></i><span>Panduan Interpretasi &amp; Cara Membaca Data bagi Warga</span></div>
                <p class="text-slate-700 text-sm leading-relaxed">{{ $meta['interpretation'] }}</p>
            </div>
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100">Instrumen Metadata Statistik Indikator (MSIND) - Standar Satu Data Indonesia</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Konsep Baku Statistik:</span>
                        <p class="font-semibold text-slate-900 text-sm">{{ $meta['concept'] }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Definisi Operasional:</span>
                        <p class="text-slate-700 leading-relaxed">{{ $meta['definition'] }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Metode &amp; Rumus Perhitungan:</span>
                        <p class="font-mono text-slate-800 bg-white p-2 rounded-lg border border-slate-200">{{ $meta['calculation_method'] }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Ukuran &amp; Frekuensi:</span>
                        <p class="text-slate-800">Satuan: <strong>{{ $meta['measure'] }}</strong> • Pemutakhiran: <strong>{{ $meta['update_frequency'] }}</strong> • Akses: <strong>{{ $meta['access_level'] }}</strong></p>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-3xl border border-slate-200/90 p-8 text-center text-sm text-slate-500">Metadata SDI belum tersedia untuk dataset ini.</div>
        @endif
    </div>
    @else
        <div class="bg-white rounded-3xl border border-slate-200/90 p-8 text-center text-sm text-slate-500">Dataset ini hanya berisi metadata dan belum memiliki record untuk dianalisis. Lihat tab Metadata SDI untuk panduan membaca.</div>
    @endif

    {{-- Infographic Modal --}}
    <div x-show="isInfographicOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-in">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-4xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden text-white">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30"><i data-lucide="image" class="w-5 h-5"></i></div>
                    <div>
                        <h2 class="text-base font-bold text-white">Pembuat Kartu Infografis Satu Data Kalbar</h2>
                        <p class="text-xs text-slate-400">Simpan gambar ringkasan data untuk media sosial atau bahan presentasi</p>
                    </div>
                </div>
                <button @click="isInfographicOpen = false" class="p-2 text-slate-400 hover:text-white rounded-xl hover:bg-slate-800 transition"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="px-6 py-3 bg-slate-900/60 border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-semibold">Rasio Gambar:</span>
                    <div class="flex gap-1.5 p-1 bg-slate-950 rounded-xl border border-slate-800">
                        <button @click="infographicRatio = '1:1'" :class="infographicRatio === '1:1' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-400 hover:text-white'" class="px-3 py-1.5 rounded-lg font-bold transition">1:1 Persegi (Medsos)</button>
                        <button @click="infographicRatio = '16:9'" :class="infographicRatio === '16:9' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-400 hover:text-white'" class="px-3 py-1.5 rounded-lg font-bold transition">16:9 Banner (Paparan)</button>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-semibold">Palet Warna:</span>
                    <div class="flex gap-2">
                        <button @click="infographicTheme = 'emerald'" class="w-6 h-6 rounded-full bg-emerald-500 border-2 transition" :class="infographicTheme === 'emerald' ? 'border-white scale-110' : 'border-transparent opacity-60'" title="Emerald Kalbar"></button>
                        <button @click="infographicTheme = 'slate'" class="w-6 h-6 rounded-full bg-cyan-500 border-2 transition" :class="infographicTheme === 'slate' ? 'border-white scale-110' : 'border-transparent opacity-60'" title="Executive Cyan"></button>
                        <button @click="infographicTheme = 'indigo'" class="w-6 h-6 rounded-full bg-indigo-500 border-2 transition" :class="infographicTheme === 'indigo' ? 'border-white scale-110' : 'border-transparent opacity-60'" title="Royal Indigo"></button>
                    </div>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto p-6 flex flex-col items-center gap-4 bg-slate-950/50">
                <div id="infographicCard" class="w-full max-w-2xl p-8 rounded-3xl border bg-gradient-to-br text-white shadow-2xl" :class="[infographicTheme === 'emerald' ? 'from-slate-950 via-emerald-950 to-slate-900 border-emerald-500/40' : (infographicTheme === 'slate' ? 'from-slate-950 via-slate-900 to-black border-cyan-500/40' : 'from-slate-950 via-indigo-950 to-slate-900 border-indigo-500/40'), infographicRatio === '1:1' ? 'aspect-square' : 'aspect-video']">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider" :class="infographicTheme === 'emerald' ? 'text-emerald-300' : (infographicTheme === 'slate' ? 'text-cyan-300' : 'text-indigo-300')">SATU DATA KALIMANTAN BARAT</div>
                        <div class="text-[10px] font-semibold px-2 py-1 rounded-full border" :class="infographicTheme === 'emerald' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : (infographicTheme === 'slate' ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/30' : 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30')" x-text="'Data ' + latestYear"></div>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold leading-tight mb-2">{{ $dataset['title'] }}</h3>
                    <p class="text-xs text-slate-300 mb-6">{{ $dataset['organization']['name'] }}</p>
                    <div class="flex flex-wrap items-end gap-4 mb-6">
                        <div>
                            <div class="text-[10px] uppercase tracking-wider text-slate-400 mb-1">Capaian Provinsi</div>
                            <div class="text-4xl sm:text-5xl font-black tabular-nums" :class="infographicTheme === 'emerald' ? 'text-emerald-400' : (infographicTheme === 'slate' ? 'text-cyan-400' : 'text-indigo-400')">
                                <span x-text="fmtNumber(infographicProvValue, 2)"></span>
                                <span class="text-sm font-normal text-slate-300">{{ $dataset['unit'] }}</span>
                            </div>
                        </div>
                        <div class="text-sm font-bold" :class="infographicImprovement ? 'text-emerald-400' : 'text-rose-400'">
                            <span x-text="(infographicDelta > 0 ? '+' : '') + fmtNumber(infographicDelta, 2) + '% YoY'"></span>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">3 Wilayah Tertinggi</div>
                        <template x-for="(reg, i) in infographicTop3" :key="reg.region_code">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-200"><span x-text="'#' + (i + 1) + ' ' + (reg.region_name || reg.region_code)"></span></span>
                                <span class="font-black tabular-nums" x-text="fmtNumber(reg.value, 2) + ' {{ $dataset['unit'] }}'"></span>
                            </div>
                        </template>
                    </div>
                    <div class="mt-6 pt-3 border-t border-white/10 text-[9px] text-slate-400">Sumber: {{ $dataset['organization']['name'] }} • Portal Resmi Satu Data Kalimantan Barat</div>
                </div>
                <button @click="downloadInfographicPNG()" :disabled="isGeneratingImage" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-60 text-white rounded-xl text-sm font-bold transition shadow-lg">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span x-text="isGeneratingImage ? 'Menyiapkan Gambar...' : 'Unduh Gambar PNG (High-Res)'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Citation Modal --}}
    <div x-show="isCitationOpen" x-cloak @click.self="isCitationOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs animate-in">
        <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-xl bg-amber-100 text-amber-700"><i data-lucide="quote" class="w-4 h-4"></i></div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Sitasi Otomatis Dataset</h2>
                        <p class="text-xs text-slate-500">Salin referensi resmi untuk skripsi, jurnal, atau dokumen perencanaan</p>
                    </div>
                </div>
                <button @click="isCitationOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto">
                <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button @click="citationFormat = 'apa'" :class="citationFormat === 'apa' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">APA (7th)</button>
                    <button @click="citationFormat = 'ieee'" :class="citationFormat === 'ieee' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">IEEE</button>
                    <button @click="citationFormat = 'sdi'" :class="citationFormat === 'sdi' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Format Resmi SDI/BPS</button>
                    <button @click="citationFormat = 'bibtex'" :class="citationFormat === 'bibtex' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">BibTeX</button>
                </div>
                <pre class="p-4 rounded-2xl bg-slate-900 text-emerald-200 text-xs leading-relaxed whitespace-pre-wrap font-mono overflow-x-auto" x-text="citationText"></pre>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] text-slate-500">Mencantumkan produsen data, tahun data terakhir, dan tanggal akses hari ini.</span>
                    <button @click="copyCitation()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition cursor-pointer shrink-0">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span x-text="citationCopied ? 'Sitasi Tersalin!' : 'Salin Sitasi'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- API Access Modal --}}
    <div x-show="isApiModalOpen" x-cloak @click.self="isApiModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs animate-in">
        <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-xl bg-blue-100 text-blue-700"><i data-lucide="code-2" class="w-4 h-4"></i></div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Akses API Dataset</h2>
                        <p class="text-xs text-slate-500">Integrasikan langsung ke Python, R, JavaScript, atau sistem instansi</p>
                    </div>
                </div>
                <button @click="isApiModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto text-xs">
                <div class="space-y-2">
                    <label class="font-bold text-slate-700 block">Endpoint REST API (JSON):</label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly :value="apiEndpointUrl" class="flex-1 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-mono text-slate-800 text-[11px] outline-none">
                        <button @click="copyText(apiEndpointUrl, 'endpoint')" class="px-3 py-2 bg-slate-900 hover:bg-emerald-700 text-white rounded-xl font-bold transition cursor-pointer shrink-0" x-text="apiCopiedKey === 'endpoint' ? 'Tersalin!' : 'Salin'"></button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-xl font-semibold">
                    <button @click="apiSnippetLang = 'curl'" :class="apiSnippetLang === 'curl' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">cURL</button>
                    <button @click="apiSnippetLang = 'python'" :class="apiSnippetLang === 'python' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Python (pandas)</button>
                    <button @click="apiSnippetLang = 'r'" :class="apiSnippetLang === 'r' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">R</button>
                    <button @click="apiSnippetLang = 'js'" :class="apiSnippetLang === 'js' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">JavaScript</button>
                </div>
                <div class="relative">
                    <pre class="p-4 rounded-2xl bg-slate-900 text-sky-200 text-[11px] leading-relaxed whitespace-pre-wrap font-mono overflow-x-auto" x-text="apiSnippetCode"></pre>
                    <button @click="copyText(apiSnippetCode, 'snippet')" class="absolute top-3 right-3 px-2.5 py-1 bg-slate-800 hover:bg-emerald-600 text-white rounded-lg text-[10px] font-bold transition cursor-pointer" x-text="apiCopiedKey === 'snippet' ? 'Tersalin!' : 'Salin Kode'"></button>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <span class="text-slate-500">Tanpa API key &bull; Tersedia juga format CKAN v3</span>
                    <a href="/api-docs" class="font-bold text-emerald-700 hover:text-emerald-800 inline-flex items-center gap-1">Buka Dokumentasi API Lengkap <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
                </div>
            </div>
        </div>
    </div>

    {{-- Correction / Feedback Modal --}}
    <div x-show="isReportModalOpen" x-cloak @click.self="isReportModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs animate-in">
        <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-lg max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-xl bg-rose-100 text-rose-700"><i data-lucide="flag" class="w-4 h-4"></i></div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Laporkan Koreksi / Masukan Data</h2>
                        <p class="text-xs text-slate-500">Sampaikan temuan perbedaan angka atau saran perbaikan ke Walidata</p>
                    </div>
                </div>
                <button @click="isReportModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form @submit.prevent="submitCorrection()" class="p-6 space-y-4 overflow-y-auto text-xs">
                <div x-show="reportSuccess" x-cloak class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
                    <div class="font-bold text-sm">Laporan Terkirim!</div>
                    <p>Terima kasih, masukan Anda telah dicatat dengan nomor tiket <strong class="font-mono" x-text="reportTicket"></strong> dan akan ditinjau oleh tim Walidata.</p>
                </div>
                <div x-show="reportError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-medium" x-text="reportError"></div>
                <div x-show="!reportSuccess" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" required x-model="reportForm.requester_name" placeholder="Nama Anda" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                            <input type="email" required x-model="reportForm.requester_email" placeholder="nama@instansi.go.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Instansi / Kampus / Organisasi</label>
                        <input type="text" x-model="reportForm.organization" placeholder="Contoh: Bappeda Prov. Kalbar / Universitas Tanjungpura" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Rincian Koreksi atau Pertanyaan *</label>
                        <textarea required rows="4" x-model="reportForm.description" placeholder="Sebutkan wilayah, tahun, nilai yang janggal, atau referensi resmi pembanding..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="isReportModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="reportSubmitting" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold transition cursor-pointer" x-text="reportSubmitting ? 'Mengirim...' : 'Kirim Laporan'"></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $compactRecords = array_map(function ($r) {
        $row = [
            (string) $r['region_code'],
            (int) $r['year'],
            (float) $r['value'],
        ];
        $cat = $r['category_code'] ?? null;
        $status = ($r['status'] ?? 'final') !== 'final' ? (string) $r['status'] : null;
        $pLabel = (! empty($r['period_label']) && (string) $r['period_label'] !== (string) $r['year']) ? (string) $r['period_label'] : null;
        $note = ! empty($r['note']) ? (string) $r['note'] : null;
        if ($note !== null) {
            $row[] = $cat; $row[] = $status; $row[] = $pLabel; $row[] = $note;
        } elseif ($pLabel !== null) {
            $row[] = $cat; $row[] = $status; $row[] = $pLabel;
        } elseif ($status !== null) {
            $row[] = $cat; $row[] = $status;
        } elseif ($cat !== null) {
            $row[] = $cat;
        }
        return $row;
    }, $dataset['records'] ?? []);
@endphp
<script>
window.__DATASET__ = {!! js_json([
    'dataset' => [
        'id' => $dataset['id'],
        'slug' => $dataset['slug'],
        'title' => $dataset['title'],
        'description' => $dataset['description'],
        'unit' => $dataset['unit'],
        'frequency' => $dataset['frequency'],
        'polarity' => $dataset['polarity'],
        'has_categories' => (bool) $dataset['has_categories'],
        'categories' => array_map(fn ($c) => ['id' => $c['id'], 'code' => $c['code'], 'name' => $c['name']], $dataset['categories'] ?? []),
        'organization' => ['name' => $dataset['organization']['name'] ?? '-', 'slug' => $dataset['organization']['slug'] ?? '-'],
        'topic' => ['name' => $dataset['topic']['name'] ?? '-'],
        'compact_records' => $compactRecords,
        'latestRecord' => $dataset['latestRecord'] ? ['year' => $dataset['latestRecord']['year'], 'value' => $dataset['latestRecord']['value']] : null,
        'deltaYoY' => $dataset['deltaYoY'] ?? null,
    ],
    'regions' => array_map(fn ($r) => ['code' => $r['code'], 'name' => $r['name'], 'type' => $r['type']], $regions),
    'provinceCode' => $provinceCode,
    'provinceName' => portal('provinceName'),
    'presentation' => $presentation,
    'narratives' => array_map(fn ($n) => ['headline' => $n['headline'], 'narrative_body' => $n['narrative_body'], 'key_takeaways' => $n['key_takeaways'] ?? [], 'provider' => $n['provider'] ?? 'rule_engine'], $narratives),
]) !!};
</script>
@endpush
