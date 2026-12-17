@extends('layouts.app')

@section('title', portal('name').' - Portal Data Terbuka Resmi')

@section('content')
<div class="flex flex-col min-h-screen">
    {{-- 1. HERO SECTION --}}
    <header class="hero-pattern text-white py-16 px-4 sm:px-6 lg:px-8 relative z-20">
        <div class="max-w-4xl mx-auto text-center relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] sm:text-xs font-semibold mb-4 border border-emerald-400/30 max-w-full">
                <i data-lucide="check-circle" class="w-3.5 h-3.5 shrink-0"></i>
                <span class="hidden sm:inline">Data Terbuka, Akurat, Mutakhir, dan Terintegrasi</span>
                <span class="sm:hidden truncate">Data Terbuka, Akurat &amp; Terpadu</span>
            </div>

            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white mb-4 leading-tight break-words">
                Akses Cepat Data Kalimantan Barat
            </h1>

            <p class="text-emerald-100 text-sm sm:text-base max-w-2xl mx-auto mb-8 font-light leading-relaxed">
                Akses data resmi pembangunan daerah, pangan, ekonomi, dan kesehatan dari {{ $stats['totalOPD'] }} instansi di Kalimantan Barat. Akurat, terverifikasi, dan siap digunakan.
            </p>

            {{-- Real-time Hero Search --}}
            <div x-data="heroSearch" class="w-full max-w-2xl mx-auto text-left relative z-30">
                <div class="relative">
                    <form @submit.prevent="submit()">
                        <div class="flex items-center bg-white rounded-2xl shadow-xl overflow-hidden p-1.5 border-2 border-emerald-400/50 focus-within:border-emerald-400">
                            <div class="pl-3 text-slate-400 shrink-0">
                                <i data-lucide="search" class="w-4 h-4 sm:w-5 sm:h-5 text-emerald-600"></i>
                            </div>
                            <input type="text" x-model="query" @focus="open = true" @click.outside="open = false" placeholder="Cari topik, indikator, atau wilayah..." class="min-w-0 flex-1 px-2.5 sm:px-3 py-2 sm:py-3 text-slate-800 text-xs sm:text-base outline-none bg-transparent placeholder:text-slate-400 font-normal" autocomplete="off">
                            <button type="submit" class="bg-emerald-700 hover:bg-emerald-600 text-white font-semibold px-3 sm:px-5 py-2 sm:py-3 rounded-xl text-xs sm:text-sm transition shadow-xs shrink-0 cursor-pointer">Cari Data</button>
                        </div>
                    </form>

                    <div x-show="open && query.trim().length > 0" x-cloak class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden z-50 animate-in">
                        <div class="p-3 text-xs font-bold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <span>Rekomendasi Dataset</span>
                                <span x-show="searching" class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                            </span>
                            <span class="text-[11px] text-emerald-700 font-semibold tabular-nums"><span x-text="results.length"></span> ditemukan</span>
                        </div>
                        <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto thin-scroll">
                            <template x-if="results.length > 0">
                                <div>
                                    <template x-for="d in results" :key="d.id || d.slug">
                                        <button type="button" @click="openDataset(d.slug)" class="w-full p-3.5 hover:bg-emerald-50/80 cursor-pointer flex justify-between items-center transition group text-left">
                                            <div class="pr-4 min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <div class="font-bold text-slate-800 text-sm group-hover:text-emerald-800 transition line-clamp-1" x-text="d.title"></div>
                                                    <span x-show="d.hasSpatial" class="text-[9px] px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-bold border border-sky-200 shrink-0">🗺️ Spasial</span>
                                                </div>
                                                <div class="text-xs text-slate-400 mt-1 flex flex-wrap items-center gap-1.5">
                                                    <span class="font-medium text-slate-600" x-text="d.organization?.name"></span>
                                                    <span>•</span>
                                                    <span x-text="d.topic?.name"></span>
                                                    <template x-if="d.unit">
                                                        <span>• Satuan: <span x-text="d.unit"></span></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <span class="text-xs text-emerald-600 font-semibold inline-flex items-center gap-1 shrink-0 ml-2 group-hover:translate-x-0.5 transition">Buka <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                            <template x-if="results.length === 0">
                                <div class="p-6 text-center text-xs text-slate-500">
                                    <div x-show="searching" class="flex items-center justify-center gap-2 text-emerald-600 font-medium">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-ping"></span>
                                        Mencari dataset...
                                    </div>
                                    <div x-show="!searching">
                                        Tidak ada rekomendasi langsung untuk &ldquo;<span x-text="query"></span>&rdquo;.
                                        <div class="mt-1 text-slate-400">Tekan tombol Cari Data atau Enter untuk pencarian mendalam di katalog.</div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 text-xs text-emerald-200">
                    <span class="font-medium text-[10px] sm:text-[11px] opacity-90 w-full sm:w-auto text-center sm:text-left mb-0.5 sm:mb-0">Pencarian Populer:</span>
                    <button type="button" @click="selectPill('ikan')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">🐟 Konsumsi Ikan</button>
                    <button type="button" @click="selectPill('kemiskinan')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">📉 Angka Kemiskinan</button>
                    <button type="button" @click="selectPill('stunting')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">👶 Prevalensi Stunting</button>
                    <button type="button" @click="selectPill('jalan')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">🛣️ Jalan Mantap</button>
                    <button type="button" @click="selectPill('ipm')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">📈 IPM</button>
                    <button type="button" @click="selectPill('padi')" class="px-2.5 py-1 rounded-full bg-emerald-900/60 hover:bg-emerald-800 text-emerald-100 border border-emerald-700/50 text-[11px] sm:text-xs transition cursor-pointer">🌾 Produksi Padi</button>
                </div>
            </div>
        </div>
    </header>

    {{-- 2. MACRO KPI STATS BAR --}}
    <section id="statistik" class="bg-white border-b border-slate-200 py-8 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 text-center">
                <div class="p-3 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 shadow-xs">
                    <div class="text-xl sm:text-3xl font-extrabold text-emerald-700 font-sans tabular-nums">{{ number_format($stats['totalIndicators'], 0, ',', '.') }}+</div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-700 mt-1">Indikator Terverifikasi</div>
                    <div class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5 truncate">Sesuai Metadata SDI</div>
                </div>
                <div class="p-3 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 shadow-xs">
                    <div class="text-xl sm:text-3xl font-extrabold text-teal-700 font-sans tabular-nums">{{ number_format($stats['totalRecords'], 0, ',', '.') }}+</div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-700 mt-1">Record Deret Waktu</div>
                    <div class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5 truncate">{{ $coverageLabel }}</div>
                </div>
                <div class="p-3 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 shadow-xs">
                    <div class="text-xl sm:text-3xl font-extrabold text-cyan-700 font-sans tabular-nums">{{ $stats['totalOPD'] }} OPD</div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-700 mt-1">Produsen Data</div>
                    <div class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5 truncate">Provinsi &amp; Kab/Kota</div>
                </div>
                <div class="p-3 sm:p-5 rounded-2xl bg-slate-50 border border-slate-100 shadow-xs">
                    <div class="text-xl sm:text-3xl font-extrabold text-amber-600 font-sans tabular-nums">{{ $stats['totalRegions'] }} Wilayah</div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-700 mt-1">Cakupan Wilayah</div>
                    <div class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5 truncate">{{ portal('regionScopeLabel') }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2.5 JADWAL RILIS DATA BANNER --}}
    <section class="bg-gradient-to-r from-emerald-900 via-teal-950 to-slate-900 text-white py-4 sm:py-5 border-b border-emerald-900/60 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 flex items-center justify-center shrink-0">
                    <i data-lucide="calendar" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="font-bold text-sm sm:text-base text-white flex items-center gap-2">
                        <span>Jadwal Rilis Data Resmi Kalbar (Advance Release Calendar)</span>
                        <span class="hidden sm:inline px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-400/30">Fitur Baru</span>
                    </div>
                    <p class="text-emerald-200/80 text-xs mt-0.5 max-w-2xl">Ketahui jadwal pemutakhiran dan rencana rilis data indikator pembangunan dari seluruh OPD Pemerintah Provinsi Kalimantan Barat.</p>
                </div>
            </div>
            <a href="/jadwal-rilis" class="px-3.5 py-1.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold rounded-lg text-xs transition shadow-xs whitespace-nowrap flex items-center gap-1.5 self-start md:self-auto shrink-0">
                <span>Lihat Jadwal Rilis</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>
    </section>

    {{-- 2.6 ANALYTICS HUB BANNER --}}
    <section class="bg-white border-b border-slate-200 py-4 sm:py-5 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="font-bold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                        <span>Analisis &amp; Visualisasi Lintas-Indikator</span>
                        <span class="hidden sm:inline px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-600 text-white">Analytics Hub</span>
                    </div>
                    <p class="text-slate-600 text-xs mt-0.5 max-w-2xl">Tren, disparitas antar kab/kota, dan konsentrasi produksi — seluruh angka dari <span class="font-mono text-[11px]">data_records</span> dengan badge kualitas tier A/B dan tahun data.</p>
                </div>
            </div>
            <a href="/analisis" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-lg text-xs transition shadow-xs whitespace-nowrap flex items-center gap-1.5 self-start md:self-auto shrink-0">
                <span>Masuk Analytics Hub</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>
    </section>

    {{-- 3. QUICK TOPICS GRID --}}
    <section id="topik" class="py-12 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6 sm:mb-8">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 break-words">Jelajahi Berdasarkan Topik Urusan</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">Kategori sektor utama pembangunan Kalimantan Barat</p>
                </div>
                <a href="/dataset" class="text-xs sm:text-sm font-semibold text-emerald-700 hover:text-emerald-800 flex items-center gap-1 shrink-0 self-start sm:self-auto">Lihat Semua Topik <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($topics as $t)
                    @php
                        $s = strtolower($t['icon'] ?: $t['slug']);
                        if (str_contains($s, 'fish') || str_contains($s, 'pangan') || str_contains($s, 'ikan') || str_contains($s, 'laut')) { $icon = 'fish'; $bg = 'bg-emerald-100 text-emerald-700'; }
                        elseif (str_contains($s, 'activity') || str_contains($s, 'kesehatan') || str_contains($s, 'stunting') || str_contains($s, 'gizi')) { $icon = 'activity'; $bg = 'bg-rose-100 text-rose-700'; }
                        elseif (str_contains($s, 'trending') || str_contains($s, 'sosial') || str_contains($s, 'ekonomi') || str_contains($s, 'kemiskinan')) { $icon = 'trending-up'; $bg = 'bg-blue-100 text-blue-700'; }
                        elseif (str_contains($s, 'graduation') || str_contains($s, 'pendidikan') || str_contains($s, 'sekolah')) { $icon = 'graduation-cap'; $bg = 'bg-amber-100 text-amber-700'; }
                        elseif (str_contains($s, 'map') || str_contains($s, 'infra') || str_contains($s, 'jalan') || str_contains($s, 'jembatan')) { $icon = 'map-pin'; $bg = 'bg-indigo-100 text-indigo-700'; }
                        elseif (str_contains($s, 'trees') || str_contains($s, 'lingkungan') || str_contains($s, 'hutan')) { $icon = 'trees'; $bg = 'bg-teal-100 text-teal-700'; }
                        else { $icon = 'database'; $bg = 'bg-slate-100 text-slate-700'; }
                    @endphp
                    <a href="/dataset?topic={{ $t['slug'] }}" class="p-4 rounded-xl bg-white border border-slate-200 hover:border-emerald-500 hover:shadow-md transition text-left group">
                        <div class="w-10 h-10 rounded-lg {{ $bg }} flex items-center justify-center mb-3 group-hover:scale-110 transition">
                            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                        </div>
                        <div class="font-bold text-slate-800 text-sm">{{ $t['name'] }}</div>
                        <div class="text-xs text-emerald-700 font-semibold mt-1">{{ $t['datasetCount'] ?? 0 }} Dataset Terverifikasi</div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. FEATURED DATASETS --}}
    <section id="dataset" class="py-14 bg-white border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-8 pb-6 border-b border-slate-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                            <i data-lucide="file-text" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i> Deret Waktu Terbuka
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-blue-800 bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-200">
                            <i data-lucide="bar-chart-3" class="w-3.5 h-3.5 text-blue-600 shrink-0"></i> Ringkasan Analitik
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                            <i data-lucide="book-open" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i> Literasi Statistik
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight break-words">Dataset Unggulan Kalimantan Barat</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1 max-w-3xl leading-relaxed">Pantau indikator utama Kalimantan Barat. Lihat perkembangan dari tahun ke tahun, dengarkan ringkasan audio, dan pahami arti datanya dengan mudah.</p>
                </div>
                <a href="/dataset" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs rounded-xl shadow-xs transition shrink-0 self-start lg:self-auto">
                    <span>Buka Katalog Lengkap</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 shrink-0"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($featuredDatasets as $d)
                    @php
                        $theme = ($d['topic']['slug'] ?? '') === 'kesehatan' || ($d['polarity'] ?? '') === 'negative' ? 'rose' : (in_array($d['topic']['slug'] ?? '', ['sosial', 'infrastruktur'], true) ? 'blue' : 'emerald');
                    @endphp
                    <x-narasi-card :dataset="$d" :theme-color="$theme" :sparkline="$sparklines[$d['id']] ?? []" :province-code="portal('provinceCode')" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. POJOK LITERASI --}}
    <section id="literasi" class="py-14 bg-gradient-to-b from-slate-50 to-slate-100/80 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-10">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] sm:text-xs font-bold mb-3 border border-emerald-200 max-w-full">
                    <i data-lucide="book-open" class="w-3.5 h-3.5 text-emerald-700 shrink-0"></i>
                    <span class="hidden sm:inline">Pusat Literasi Statistik &amp; Edukasi Warga</span>
                    <span class="sm:hidden truncate">Pusat Literasi Data Kalbar</span>
                </div>
                <h2 class="text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight break-words">Pojok Literasi &amp; Panduan Membaca Data</h2>
                <p class="text-slate-600 text-xs sm:text-sm mt-2 leading-relaxed">Prinsip Satu Data Indonesia: Data terbuka bukan sekadar deretan angka mentah, melainkan dasar pemahaman bersama. Kenali konsep, metodologi baku, dan cara menafsirkan indikator sebelum mengambil keputusan publik.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center mb-4">
                        <i data-lucide="calculator" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Bagaimana Kemiskinan Diukur?</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mb-4">BPS mengukur kemiskinan dari pemenuhan kebutuhan dasar minimum <strong>2.100 kkal per hari</strong> per orang ditambah biaya non-makanan esensial (perumahan, pakaian, pendidikan, kesehatan).</p>
                    <div class="bg-blue-50/70 p-3 rounded-xl border border-blue-100 text-[11px] text-blue-900 space-y-1">
                        <div>&bull; <strong>P0 (Headcount):</strong> Persentase jumlah orang miskin.</div>
                        <div>&bull; <strong>P1 (Kedalaman):</strong> Rata-rata jarak pengeluaran ke batas garis miskin.</div>
                        <div>&bull; <strong>P2 (Keparahan):</strong> Ketimpangan antar sesama warga miskin.</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center mb-4">
                        <i data-lucide="shield-alert" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Stunting Bukan Sekadar Kurus</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mb-4">Secara medis, stunting adalah <em>hambatan pertumbuhan organ dan otak</em> permanen akibat kekurangan asupan gizi selama 1.000 Hari Pertama Kehidupan (sejak janin hingga usia 2 tahun).</p>
                    <div class="bg-rose-50/70 p-3 rounded-xl border border-rose-100 text-[11px] text-rose-900 space-y-1">
                        <div>&bull; <strong>Batas WHO:</strong> Level di bawah 20% adalah batas aman.</div>
                        <div>&bull; <strong>Dapat Dicegah:</strong> 100% bisa dicegah dengan ASI eksklusif &amp; protein hewani.</div>
                        <div>&bull; <strong>Target Kalbar:</strong> Menuju angka satu digit di tahun 2030.</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center mb-4">
                        <i data-lucide="database" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Data Rapi &amp; Terstruktur (Tidy Data)</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mb-4">Setiap indikator pembangunan disimpan dalam tabel deret waktu terstandarisasi. Memudahkan warga, akademisi, dan analis untuk langsung mengolah data tanpa proses pembersihan file berulang.</p>
                    <div class="bg-emerald-50/70 p-3 rounded-xl border border-emerald-100 text-[11px] text-emerald-900 space-y-1">
                        <div>&bull; <strong>Format Terstandarisasi:</strong> 1 observasi per baris, ramah formula Excel dan aplikasi data.</div>
                        <div>&bull; <strong>Metadata Baku:</strong> Dilengkapi definisi operasional dan metodologi resmi.</div>
                        <div>&bull; <strong>Terintegrasi:</strong> Terhubung otomatis ke sistem Satu Data Indonesia Pusat.</div>
                    </div>
                </div>
            </div>

            <x-glossary-modal />
        </div>
    </section>
</div>
@endsection
