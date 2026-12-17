@extends('layouts.app')

@section('title', 'Katalog Dataset Kalimantan Barat - Satu Data Kalbar')
@section('meta_description', 'Eksplorasi indikator pembangunan terverifikasi dari Organisasi Perangkat Daerah se-Kalbar dengan filter multifaset dan unduhan Tidy Data.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="catalogPage()">
    {{-- Header --}}
    <div class="mb-8">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Katalog Data Terpadu Kalbar</span>
            <span class="text-xs text-slate-500 font-medium tabular-nums"><span x-text="filtered.length"></span> dari {{ count($clientDatasets) }} indikator makro terverifikasi</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight break-words">Katalog Dataset Kalimantan Barat</h1>
        <p class="text-slate-500 text-sm mt-1 max-w-2xl">Seluruh data tersusun rapi per tahun dan wilayah, bebas dari lampiran berkas yang bertumpuk. Siap diakses via web, peta wilayah, unduhan CSV/Excel, atau integrasi API.</p>
    </div>

    {{-- Filter Card --}}
    <div class="bg-white rounded-3xl border border-slate-200/90 p-4 sm:p-6 shadow-xs mb-8 space-y-4">
        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-2xl px-3 py-2 sm:px-3.5 sm:py-2.5 focus-within:border-emerald-500 focus-within:bg-white transition">
            <i data-lucide="search" class="w-4 h-4 sm:w-5 sm:h-5 text-slate-400 shrink-0"></i>
            <input type="text" x-model="searchQuery" placeholder="Cari indikator, OPD, atau kata kunci..." aria-label="Cari dataset di katalog" class="min-w-0 flex-1 bg-transparent text-xs sm:text-sm text-slate-800 outline-none placeholder:text-slate-400 font-medium">
            <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''" aria-label="Hapus kata kunci pencarian" class="text-xs text-slate-400 hover:text-slate-600 px-2 py-1 rounded cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <div class="lg:col-span-1">
                <label class="block text-slate-500 font-semibold mb-1">Topik Urusan:</label>
                <select x-model="selectedTopic" aria-label="Filter berdasarkan topik urusan" class="w-full max-w-full p-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 outline-none focus:border-emerald-500 cursor-pointer font-medium text-xs truncate">
                    <option value="all">Semua Topik</option>
                    @foreach ($topics as $t)
                        <option value="{{ $t['slug'] }}">{{ $t['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <label class="text-slate-500 font-semibold truncate">OPD Produsen ({{ count($organizations) }} Instansi):</label>
                    <button type="button" @click="isOrgModalOpen = true" class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800 underline cursor-pointer shrink-0 ml-1">Direktori {{ count($organizations) }} OPD</button>
                </div>
                <select x-model="selectedOrg" aria-label="Filter berdasarkan OPD produsen" class="w-full max-w-full p-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 outline-none focus:border-emerald-500 cursor-pointer truncate font-medium text-xs">
                    <option value="all">Semua OPD ({{ count($organizations) }} Instansi)</option>
                    @foreach ($organizations as $org)
                        <option value="{{ $org['slug'] }}">{{ $org['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-1">
                <label class="block text-slate-500 font-semibold mb-1">Frekuensi:</label>
                <select x-model="selectedFreq" aria-label="Filter berdasarkan frekuensi publikasi" class="w-full max-w-full p-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 outline-none focus:border-emerald-500 cursor-pointer capitalize font-medium text-xs">
                    <option value="all">Semua Frekuensi</option>
                    <template x-for="freq in availableFrequencies" :key="freq">
                        <option :value="freq" x-text="freq"></option>
                    </template>
                </select>
            </div>
            <div class="lg:col-span-1">
                <label class="block text-slate-500 font-semibold mb-1">Urutkan:</label>
                <select x-model="sortBy" aria-label="Urutan tampilan dataset" class="w-full max-w-full p-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 outline-none focus:border-emerald-500 cursor-pointer font-medium text-xs">
                    <option value="updated">Terbaru</option>
                    <option value="title">Judul (A–Z)</option>
                    <option value="yoy">Pertumbuhan YoY</option>
                </select>
            </div>
        </div>

        <div class="pt-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-t border-slate-100 pt-3">
                <button type="button" @click="advancedOpen = !advancedOpen" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-emerald-700 cursor-pointer transition text-left">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                    <span x-text="advancedOpen ? 'Tutup Filter Lanjutan' : 'Filter Lanjutan (Peta, Kategori, Tahun)'"></span>
                </button>
                <span class="text-[11px] text-slate-500 font-medium tabular-nums">Ditemukan <span x-text="filtered.length"></span> dataset</span>
            </div>

            <div x-show="advancedOpen" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 mt-2 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs animate-in">
                <div>
                    <label class="block text-slate-600 font-semibold mb-1 flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600"></i><span>Ketersediaan Data Spasial:</span></label>
                    <select x-model="selectedSpatial" class="w-full p-2 rounded-xl border border-slate-200 bg-white text-slate-800 outline-none focus:border-emerald-500 cursor-pointer">
                        <option value="all">Semua Tipe Wilayah</option>
                        <option value="spatial">Peta Tematik (14 Kab/Kota)</option>
                        <option value="non-spatial">Non-Spasial / Provinsi Saja</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-600 font-semibold mb-1 flex items-center gap-1"><i data-lucide="layers" class="w-3.5 h-3.5 text-indigo-600"></i><span>Struktur Disagregasi:</span></label>
                    <select x-model="selectedCategoryFilter" class="w-full p-2 rounded-xl border border-slate-200 bg-white text-slate-800 outline-none focus:border-emerald-500 cursor-pointer">
                        <option value="all">Semua Struktur</option>
                        <option value="has_categories">Dengan Disagregasi (Multi-Kategori)</option>
                        <option value="single">Indikator Tunggal (Tanpa Kategori)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-600 font-semibold mb-1 flex items-center gap-1"><i data-lucide="calendar" class="w-3.5 h-3.5 text-blue-600"></i><span>Ketersediaan Deret Waktu:</span></label>
                    <select x-model="selectedYearFilter" class="w-full p-2 rounded-xl border border-slate-200 bg-white text-slate-800 outline-none focus:border-emerald-500 cursor-pointer">
                        <option value="all">Semua Tahun</option>
                        <template x-for="yr in availableYears" :key="yr">
                            <option :value="String(yr)" x-text="'Tersedia Tahun ' + yr"></option>
                        </template>
                    </select>
                </div>
            </div>
        </div>

        <div x-show="hasActiveFilters" x-cloak class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                <span class="text-slate-400 font-medium">Filter Aktif:</span>
                <span x-show="searchQuery" class="inline-flex items-center gap-1 bg-slate-100 text-slate-800 px-2.5 py-1 rounded-lg font-medium">
                    <span>Keyword: &ldquo;<span x-text="searchQuery"></span>&rdquo;</span>
                    <button @click="searchQuery = ''" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedTopic !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-800 border border-emerald-200 px-2.5 py-1 rounded-lg font-medium">
                    <span>Topik: <span x-text="topicName(selectedTopic)"></span></span>
                    <button @click="selectedTopic = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedOrg !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-800 border border-emerald-200 px-2.5 py-1 rounded-lg font-medium">
                    <span>OPD: <span x-text="orgName(selectedOrg)"></span></span>
                    <button @click="selectedOrg = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedFreq !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-blue-50 text-blue-800 border border-blue-200 px-2.5 py-1 rounded-lg font-medium capitalize">
                    <span>Frekuensi: <span x-text="selectedFreq"></span></span>
                    <button @click="selectedFreq = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedSpatial !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-teal-50 text-teal-800 border border-teal-200 px-2.5 py-1 rounded-lg font-medium">
                    <span>Spasial: <span x-text="selectedSpatial === 'spatial' ? '14 Kab/Kota' : 'Provinsi'"></span></span>
                    <button @click="selectedSpatial = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedCategoryFilter !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-800 border border-indigo-200 px-2.5 py-1 rounded-lg font-medium">
                    <span>Struktur: <span x-text="selectedCategoryFilter === 'has_categories' ? 'Disagregasi' : 'Tunggal'"></span></span>
                    <button @click="selectedCategoryFilter = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
                <span x-show="selectedYearFilter !== 'all'" x-cloak class="inline-flex items-center gap-1 bg-purple-50 text-purple-800 border border-purple-200 px-2.5 py-1 rounded-lg font-medium">
                    <span>Tahun: <span x-text="selectedYearFilter"></span></span>
                    <button @click="selectedYearFilter = 'all'" class="hover:text-rose-600"><i data-lucide="x" class="w-3 h-3"></i></button>
                </span>
            </div>
            <button @click="resetFilters()" class="inline-flex items-center gap-1 text-xs text-rose-600 hover:text-rose-700 font-semibold cursor-pointer shrink-0">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i><span>Reset Semua Filter</span>
            </button>
        </div>
    </div>

    {{-- Dataset List --}}
    <div class="space-y-4">
        <template x-if="paginated.length > 0">
            <div class="space-y-4">
                <template x-for="d in paginated" :key="d.id">
                    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs hover:shadow-md hover:border-emerald-400 transition-all duration-200 group flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="space-y-3 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200" x-text="d.topic.name"></span>
                                <span class="text-[11px] font-semibold text-slate-700 bg-slate-100 px-2.5 py-0.5 rounded-full border border-slate-200/80 uppercase" x-text="d.frequency"></span>

                                <template x-if="d.nature === 'DIRECTORY_CATALOG'">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-teal-800 bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-md">
                                        <i data-lucide="building-2" class="w-3 h-3 text-teal-600"></i><span>Direktori &amp; Kontak</span>
                                    </span>
                                </template>
                                <template x-if="d.nature === 'DOCUMENT_COLLECTION'">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-800 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-md">
                                        <i data-lucide="file-text" class="w-3 h-3 text-rose-600"></i><span>Koleksi Dokumen &amp; SOP</span>
                                    </span>
                                </template>
                                <template x-if="d.has_provisional">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-300 px-2 py-0.5 rounded-md">
                                        <i data-lucide="clock-4" class="w-3 h-3 text-amber-600"></i><span>** Data Sementara</span>
                                    </span>
                                </template>
                                <template x-if="d.has_spatial">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-emerald-600"></i><span>Peta 14 Daerah</span>
                                    </span>
                                </template>
                                <template x-if="d.has_categories">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-md">
                                        <i data-lucide="layers" class="w-3 h-3 text-indigo-600"></i><span>Disagregasi</span>
                                    </span>
                                </template>
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-md">
                                    <i data-lucide="code" class="w-3 h-3 text-blue-600"></i><span>Akses API Publik</span>
                                </span>
                            </div>

                            <a :href="'/dataset/' + d.slug">
                                <h2 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition leading-snug" x-text="d.title"></h2>
                            </a>
                            <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed" x-text="d.description"></p>

                            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 pt-1 font-medium">
                                <div class="flex items-center gap-1.5">
                                    <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span x-text="d.organization.name"></span>
                                </div>
                                <template x-if="d.nature === 'DIRECTORY_CATALOG'">
                                    <div class="flex items-center gap-1.5 text-teal-700 font-semibold">
                                        <i data-lucide="building-2" class="w-3.5 h-3.5 text-teal-600"></i><span>Katalog Entitas Publik Terbuka</span>
                                    </div>
                                </template>
                                <template x-if="d.nature === 'DOCUMENT_COLLECTION'">
                                    <div class="flex items-center gap-1.5 text-rose-700 font-semibold">
                                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-rose-600"></i><span>Standar Regulasi / SOP Pelayanan</span>
                                    </div>
                                </template>
                                <template x-if="d.nature === 'STATISTICAL_TIMESERIES'">
                                    <div class="flex items-center gap-1.5">
                                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                                        <span>Deret Waktu: <strong x-text="minYear(d) + '–' + maxYear(d)"></strong> (<span x-text="yearSpan(d)"></span> Tahun)</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex md:flex-col items-center md:items-end justify-between gap-3 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100">
                            <template x-if="d.nature === 'STATISTICAL_TIMESERIES'">
                                <div class="text-left md:text-right">
                                    <div class="text-[10px] uppercase font-bold text-slate-400">Capaian Terkini (<span x-text="maxYear(d)"></span>)</div>
                                    <div class="text-xl font-black text-slate-900 tabular-nums">
                                        <span x-show="d.has_provisional">** </span><span x-text="fmtNumber(d.latestRecord?.value, 2)"></span>
                                        <span class="text-xs font-normal text-slate-500 font-sans" x-text="d.unit"></span>
                                    </div>
                                    <div class="mt-1">
                                        <span class="inline-flex items-center gap-1 font-semibold tabular-nums rounded-lg border shadow-xs text-[10px] px-1.5 py-0.5" :class="deltaClass(d)">
                                            <span x-text="deltaLabel(d)"></span><span class="font-sans font-medium text-[10px]">YoY</span>
                                        </span>
                                    </div>
                                    <template x-if="d.quality && d.quality.tier">
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-bold" :class="qualityClass(d.quality.tier)">
                                                <i data-lucide="shield-check" class="w-3 h-3 shrink-0"></i>
                                                <span x-text="'Kualitas ' + d.quality.tier"></span>
                                                <template x-if="d.quality.latest_year">
                                                    <span class="font-semibold opacity-80" x-text="'· data terakhir ' + d.quality.latest_year"></span>
                                                </template>
                                            </span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="d.nature !== 'STATISTICAL_TIMESERIES'">
                                <div class="text-left md:text-right">
                                    <div class="text-[10px] uppercase font-bold text-slate-400" x-text="d.nature === 'DIRECTORY_CATALOG' ? 'Direktori Entitas' : 'Koleksi Dokumen'"></div>
                                    <div class="text-xl font-black text-slate-900 tabular-nums" x-text="fmtNumber(d.records_count || 0, 0) + ' '"></div>
                                    <a :href="'/dataset/' + d.slug" class="mt-1 text-xs font-bold text-emerald-700">Buka halaman khusus</a>
                                </div>
                            </template>

                            <div class="flex items-center gap-2">
                                <button @click="downloadDataset(d)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer" title="Unduh data tabular format CSV">
                                    <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600"></i><span>CSV</span>
                                </button>
                                <a :href="'/dataset/' + d.slug" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-slate-900 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                                    <span>Buka Data</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="paginated.length === 0">
            <div class="bg-white rounded-3xl border border-slate-200/90 p-8 sm:p-12 text-center space-y-4 shadow-xs">
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200/80 flex items-center justify-center mx-auto shadow-xs">
                    <i data-lucide="shield-check" class="w-7 h-7"></i>
                </div>
                <div class="max-w-lg mx-auto space-y-2">
                    <h2 class="text-base sm:text-lg font-bold text-slate-800 tracking-tight" x-text="searchQuery.trim() ? 'Tidak Ditemukan Dataset untuk Kata Kunci &ldquo;' + searchQuery + '&rdquo;' : 'Tidak Ada Dataset yang Sesuai dengan Kriteria Filter'"></h2>
                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">Kata kunci atau kombinasi filter tidak cocok dengan data yang tersedia. Coba gunakan istilah umum seperti &ldquo;kemiskinan&rdquo;, &ldquo;ikan&rdquo;, &ldquo;jalan mantap&rdquo;, atau &ldquo;ipm&rdquo;, atau reset filter.</p>
                </div>
                <div class="pt-2 flex items-center justify-center gap-3">
                    <button type="button" @click="resetFilters()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i><span>Reset Semua Filter</span>
                    </button>
                </div>
                <div class="pt-6 border-t border-slate-100 max-w-md mx-auto">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2.5">Jelajahi Topik dengan Data Terverifikasi:</p>
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        @foreach (array_slice(array_filter($topics, fn ($t) => ($t['datasetCount'] ?? 0) > 0), 0, 4) as $t)
                            <button type="button" @click="setTopic('{{ $t['slug'] }}')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-200 border border-slate-200/80 text-slate-700 transition cursor-pointer">{{ $t['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Pagination --}}
    <template x-if="totalPages > 1">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4 text-xs mt-6">
            <span class="text-slate-500 font-medium text-center sm:text-left">
                Menampilkan <strong class="text-slate-800"><span x-text="((safePage - 1) * itemsPerPage) + 1"></span>–<span x-text="Math.min(safePage * itemsPerPage, filtered.length)"></span></strong>
                dari <strong class="text-slate-800" x-text="filtered.length"></strong> indikator terverifikasi
            </span>
            <div class="flex items-center gap-1.5 flex-wrap justify-center sm:justify-end">
                <button type="button" @click="goToPage(safePage - 1)" :disabled="safePage === 1" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold text-slate-700 transition cursor-pointer shrink-0">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i><span>Sebelumnya</span>
                </button>

                <div class="sm:hidden flex items-center gap-1.5 text-slate-600 font-medium">
                    <span>Hal</span>
                    <select :value="safePage" @change="goToPage(Number($event.target.value))" class="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 font-bold text-slate-800 outline-none focus:border-emerald-600 cursor-pointer">
                        <template x-for="p in totalPages" :key="p"><option :value="p" x-text="p"></option></template>
                    </select>
                    <span>/ <span x-text="totalPages"></span></span>
                </div>

                <div class="hidden sm:flex items-center gap-1">
                    <template x-for="(item, idx) in paginationItems" :key="idx">
                        <button type="button" @click="typeof item === 'number' ? goToPage(item) : goToPage(safePage + (item === 'ellipsis-end' ? 5 : -5))"
                            class="w-8 h-8 rounded-xl font-bold text-xs transition cursor-pointer"
                            :class="item === safePage ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'"
                            x-text="typeof item === 'number' ? item : '...'"></button>
                    </template>
                </div>

                <button type="button" @click="goToPage(safePage + 1)" :disabled="safePage === totalPages" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold text-slate-700 transition cursor-pointer shrink-0">
                    <span>Berikutnya</span><i data-lucide="chevron-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </template>

    {{-- OPD Directory Modal --}}
    <div x-show="isOrgModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @click.self="isOrgModalOpen = false">
        <div class="bg-white rounded-3xl max-w-4xl w-full max-h-[85vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden animate-in">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                        <i data-lucide="building-2" class="w-5 h-5 text-emerald-700"></i>
                        <span>Direktori {{ count($organizations) }} OPD Produsen Data Kalimantan Barat</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih OPD untuk memfilter katalog atau lihat informasi kontaknya.</p>
                </div>
                <button @click="isOrgModalOpen = false" class="p-2 rounded-xl hover:bg-slate-200 text-slate-500"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-4 border-b border-slate-100 bg-white">
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400"></i>
                    <input type="text" x-model="orgModalSearch" placeholder="Cari nama OPD..." class="min-w-0 flex-1 bg-transparent text-xs text-slate-800 outline-none">
                </div>
            </div>
            <div class="overflow-y-auto thin-scroll p-4 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <template x-for="org in filteredOrgsInModal" :key="org.id">
                    <button type="button" @click="selectedOrg = org.slug; isOrgModalOpen = false" class="p-3 rounded-xl border border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/40 text-left transition">
                        <div class="font-bold text-slate-800 text-xs" x-text="org.name"></div>
                        <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap gap-x-2">
                            <span class="font-mono" x-text="org.slug"></span>
                            <template x-if="org.kode_opd"><span x-text="'· Kode: ' + org.kode_opd"></span></template>
                            <template x-if="org.website_url"><span x-text="'· ' + org.website_url"></span></template>
                        </div>
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__CATALOG__ = {!! js_json([
    'datasets' => $clientDatasets,
    'topics' => $topics,
    'organizations' => array_map(fn ($o) => [
        'id' => $o['id'], 'name' => $o['name'], 'slug' => $o['slug'],
        'kode_opd' => $o['kode_opd'] ?? null, 'website_url' => $o['website_url'] ?? null,
    ], $organizations),
    'initial' => [
        'search' => $initialSearch,
        'topic' => $initialTopic,
        'org' => $initialOrg,
        'freq' => $initialFreq,
        'sort' => $initialSort,
        'spatial' => $initialSpatial,
        'category' => $initialCategory,
        'year' => $initialYear,
    ],
]) !!};
</script>
@endpush
