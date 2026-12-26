@extends('layouts.app')

@section('title', 'Jadwal Rilis Data - Satu Data Kalimantan Barat')
@section('meta_description', 'Kalender rilis resmi (Advance Release Calendar) indikator data pembangunan Kalimantan Barat dari produsen data resmi — OPD, unit teknis, dan RSUD se-Kalbar.')

@php
    $scheduledThisMonth = 0;
    foreach ($stats['monthDistribution'] as $m) {
        if ($m['month'] === $currentMonth) { $scheduledThisMonth = $m['count']; break; }
    }
    $cc = $stats['classificationCounts'];
    $openPercent = $stats['totalItems'] > 0 ? ($cc['terbuka'] / $stats['totalItems']) * 100 : 0;
    $breakdown = array_values(array_filter([
        $cc['tertutup'] > 0 ? $cc['tertutup'].' dikecualikan' : null,
        $cc['tidakDisebutkan'] > 0 ? $cc['tidakDisebutkan'].' tidak disebutkan di sumber' : null,
    ]));
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12" x-data="releaseCalendar">
    {{-- Header --}}
    <div class="mb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold mb-3 border border-emerald-200">
                <i data-lucide="calendar-days" class="w-3.5 h-3.5 text-emerald-700"></i>
                <span>Kalender Rilis Resmi (Advance Release Calendar)</span>
            </div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight mb-3">Jadwal Rilis Data Provinsi Kalimantan Barat</h1>
            <p class="text-slate-600 text-sm sm:text-base max-w-3xl leading-relaxed">Transparansi rencana pemutakhiran dan jadwal rilis indikator data pembangunan daerah dari seluruh Organisasi Perangkat Daerah (OPD) se-Kalimantan Barat sesuai prinsip Satu Data Indonesia.</p>
        </div>
        <button type="button" @click="openRequestModal()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer shrink-0 self-start lg:self-auto">
            <i data-lucide="send" class="w-4 h-4"></i>
            <span>Ajukan Permintaan Data</span>
        </button>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs hover:border-emerald-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-medium text-slate-500">Total Rencana Rilis</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0"><i data-lucide="calendar" class="w-4 h-4"></i></div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['totalItems'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Daftar data dari asistensi resmi</div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs hover:border-emerald-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-medium text-slate-500">Produsen Data</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center shrink-0"><i data-lucide="building-2" class="w-4 h-4"></i></div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $stats['totalProducers'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Dinas, Badan, Biro, UPT &amp; RSUD Kalbar</div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs hover:border-emerald-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-medium text-slate-500">Rilis Bulan Ini (<span x-text="currentMonthName">{{ $currentMonthName }}</span>)</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0"><i data-lucide="clock" class="w-4 h-4"></i></div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-amber-700 tracking-tight">{{ $scheduledThisMonth }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Data terjadwal bulan <span x-text="currentMonthName">{{ $currentMonthName }}</span></div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs hover:border-emerald-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-medium text-slate-500">Klasifikasi Terbuka</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0"><i data-lucide="shield-check" class="w-4 h-4"></i></div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ rtrim(rtrim(number_format($openPercent, 1, ',', '.'), '0'), ',') }}%</div>
                <div class="text-[11px] mt-0.5">
                    @if (count($breakdown) > 0)
                        <span class="text-slate-500">{{ implode(' • ', $breakdown) }}</span>
                    @else
                        <span class="text-emerald-700 font-medium">Seluruhnya terbuka untuk publik</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Month Tabs --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-2 sm:p-2.5 shadow-xs mb-6">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1.5 pt-0.5 sm:pb-0 thin-scroll">
            <button @click="month = 'all'" :class="String(month) === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-900'" class="flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition-all shrink-0 cursor-pointer">
                <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i>
                <span>Semua Bulan</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" :class="String(month) === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">{{ $stats['totalItems'] }}</span>
            </button>
            <div class="w-[1px] h-6 bg-slate-200 shrink-0 mx-1"></div>
            <template x-for="m in stats.monthDistribution" :key="m.month">
                <button @click="month = m.month" :class="String(month) === String(m.month) ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800'" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition-all shrink-0 relative cursor-pointer">
                    <span x-text="m.name"></span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" :class="String(month) === String(m.month) ? 'bg-emerald-900 text-emerald-100' : (m.count > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-400')" x-text="m.count"></span>
                    <span x-show="m.month === currentMonth" class="w-1.5 h-1.5 rounded-full ml-0.5" :class="String(month) === String(m.month) ? 'bg-amber-300' : 'bg-amber-500 animate-pulse'"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs mb-6 space-y-3 sm:space-y-4">
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" x-model="search" placeholder="Cari nama data, indikator, bidang urusan, atau kata kunci..." class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition">
                <button x-show="search" x-cloak @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 rounded cursor-pointer" title="Hapus pencarian"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
            </div>
            <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                <div class="flex items-center bg-slate-100 p-1 rounded-lg border border-slate-200">
                    <button @click="viewMode = 'cards'" :class="viewMode === 'cards' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="p-1.5 rounded text-xs font-medium flex items-center gap-1.5 transition cursor-pointer" title="Tampilan Kartu"><i data-lucide="layout-grid" class="w-4 h-4"></i><span class="hidden md:inline">Kartu</span></button>
                    <button @click="viewMode = 'table'" :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="p-1.5 rounded text-xs font-medium flex items-center gap-1.5 transition cursor-pointer" title="Tampilan Tabel"><i data-lucide="table" class="w-4 h-4"></i><span class="hidden md:inline">Tabel</span></button>
                </div>
                <a :href="exportUrl" class="flex items-center gap-1.5 px-3 py-2 bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg text-xs font-semibold transition cursor-pointer" title="Unduh jadwal rilis hasil filter saat ini (CSV)"><i data-lucide="download" class="w-3.5 h-3.5 text-emerald-700"></i><span>Unduh CSV</span></a>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100 text-xs">
            <div class="flex-1 min-w-[200px] sm:max-w-xs">
                <select x-model="producer" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 cursor-pointer">
                    <option value="all">Semua Produsen Data (OPD)</option>
                    <template x-for="p in producers" :key="p.name"><option :value="p.name" x-text="p.name + ' (' + p.count + ')'"></option></template>
                </select>
            </div>
            <div class="w-auto min-w-[140px]">
                <select x-model="periodicity" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 cursor-pointer">
                    <option value="all">Semua Periodisasi</option>
                    <template x-for="item in periodicities" :key="item.name"><option :value="item.name" x-text="item.name + ' (' + item.count + ')'"></option></template>
                </select>
            </div>
            <div class="flex items-center gap-2 ml-auto text-slate-500">
                <span class="text-xs">Menampilkan <strong class="text-slate-900 font-semibold" x-text="total"></strong> jadwal</span>
                <button x-show="month !== 'all' || producer !== 'all' || periodicity !== 'all' || search.trim() !== ''" x-cloak @click="resetFilters()" class="flex items-center gap-1 px-2.5 py-1 text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md text-[11px] font-semibold transition cursor-pointer ml-1"><i data-lucide="rotate-ccw" class="w-3 h-3"></i><span>Reset Filter</span></button>
            </div>
        </div>
    </div>

    {{-- Content --}}
    <template x-if="total === 0 && !loading">
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-md mx-auto my-8 shadow-xs">
            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4"><i data-lucide="filter-x" class="w-6 h-6"></i></div>
            <h3 class="text-base font-bold text-slate-900 mb-1">Tidak Ada Jadwal Rilis yang Cocok</h3>
            <p class="text-xs text-slate-500 mb-6 leading-relaxed">Tidak ditemukan data dengan kriteria pencarian atau filter yang dipilih. Coba sesuaikan kata kunci atau atur ulang filter.</p>
            <button @click="resetFilters()" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-600 text-white rounded-lg text-xs font-semibold transition shadow-xs cursor-pointer">Tampilkan Semua Jadwal</button>
        </div>
    </template>

    <template x-if="total > 0">
        <div>
            <div x-show="loading" class="flex items-center justify-center gap-2 py-8 text-xs text-slate-500">
                <span class="w-5 h-5 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></span>
                Memuat jadwal rilis...
            </div>

            {{-- Card view --}}
            <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="item in items" :key="item.id">
                    <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i data-lucide="calendar" class="w-3 h-3 text-emerald-600"></i><span x-text="item.scheduleRaw || 'Belum dijadwalkan'"></span>
                                </div>
                                <span class="text-[11px] font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded" x-text="item.periodicity || 'Tidak Disebutkan'"></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-xs text-slate-500 mb-1.5 line-clamp-1">
                                <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i><span class="truncate" x-text="item.producer"></span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-sm sm:text-base leading-snug line-clamp-2 mb-2 group-hover:text-emerald-800 transition-colors" x-text="item.title"></h3>
                            <template x-if="item.definitionSnippet">
                                <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed mb-3" x-text="item.definitionSnippet"></p>
                            </template>
                            <template x-if="!item.definitionSnippet">
                                <p class="text-xs text-slate-400 italic mb-3" x-text="'Bidang Urusan: ' + (item.sector || 'Umum')"></p>
                            </template>
                        </div>
                        <div class="pt-3 border-t border-slate-100 mt-2">
                            <div class="flex items-center justify-between gap-2 text-xs mb-3">
                                <span class="text-slate-500 text-[11px] flex items-center gap-1"><i data-lucide="layers" class="w-3.5 h-3.5 text-slate-400"></i><span>Satuan: <strong class="text-slate-700" x-text="item.unit || '-'"></strong></span></span>
                                <span class="text-[10px] font-medium px-2 py-0.5 rounded border" :class="classificationClass(item.classification)" x-text="classificationLabel(item.classification)"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button @click="openDetail(item)" class="flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-lg text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 transition cursor-pointer"><i data-lucide="eye" class="w-3.5 h-3.5 text-slate-500"></i><span>Detail</span></button>
                                <template x-if="item.catalogSlug">
                                    <a :href="'/dataset/' + item.catalogSlug" class="flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-lg text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition"><i data-lucide="search" class="w-3.5 h-3.5 text-emerald-600"></i><span>Katalog</span></a>
                                </template>
                                <template x-if="!item.catalogSlug">
                                    <button type="button" @click="openRequestModal(item)" class="flex items-center justify-center gap-1.5 py-1.5 px-3 rounded-lg text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition cursor-pointer" title="Ajukan permintaan data atau notifikasi rilis untuk indikator ini">
                                        <i data-lucide="bell" class="w-3.5 h-3.5 text-amber-600"></i><span>Minta Data</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Table view --}}
            <div x-show="viewMode === 'table'" x-cloak class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="sm:hidden flex items-center justify-between text-[11px] text-slate-500 px-4 py-2 bg-slate-50 border-b border-slate-200">
                    <span>Geser tabel ke samping untuk melihat seluruh kolom</span>
                    <span class="font-semibold text-emerald-700">→</span>
                </div>
                <div class="overflow-x-auto thin-scroll">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4 min-w-[280px]">Nama Data / Indikator</th>
                                <th class="py-3 px-4 min-w-[220px]">Produsen Data</th>
                                <th class="py-3 px-4 min-w-[160px]">Jadwal Pemutakhiran</th>
                                <th class="py-3 px-4 w-28">Periodisasi</th>
                                <th class="py-3 px-4 w-24">Satuan</th>
                                <th class="py-3 px-4 w-28 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in items" :key="item.id">
                                <tr class="hover:bg-slate-50/80 transition-colors group">
                                    <td class="py-3 px-4 text-center font-medium text-slate-400" x-text="(page - 1) * pageSize + idx + 1"></td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-slate-900 leading-snug group-hover:text-emerald-800 transition-colors" x-text="item.title"></div>
                                        <template x-if="item.sector && item.sector !== '-'"><div class="text-[11px] text-slate-400 mt-0.5" x-text="'Urusan: ' + item.sector"></div></template>
                                    </td>
                                    <td class="py-3 px-4"><div class="flex items-center gap-1.5 text-slate-700"><i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i><span class="line-clamp-2" x-text="item.producer"></span></div></td>
                                    <td class="py-3 px-4">
                                        <template x-if="item.scheduleRaw">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200"><i data-lucide="calendar" class="w-3 h-3 text-emerald-600 shrink-0"></i><span x-text="item.scheduleRaw"></span></span>
                                        </template>
                                        <template x-if="!item.scheduleRaw">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium text-slate-500 bg-slate-100 border border-slate-200"><i data-lucide="clock" class="w-3 h-3 text-slate-400 shrink-0"></i><span>Belum dijadwalkan</span></span>
                                        </template>
                                    </td>
                                    <td class="py-3 px-4 font-medium text-slate-600" x-text="item.periodicity || 'Tidak Disebutkan'"></td>
                                    <td class="py-3 px-4 text-slate-500" x-text="item.unit || '-'"></td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button @click="openDetail(item)" class="p-1.5 rounded-md text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer" title="Lihat detail metadata"><i data-lucide="eye" class="w-4 h-4"></i></button>
                                            <template x-if="item.catalogSlug"><a :href="'/dataset/' + item.catalogSlug" class="p-1.5 rounded-md text-emerald-600 hover:text-emerald-800 hover:bg-emerald-50 transition" title="Buka dataset padanan di katalog"><i data-lucide="search" class="w-4 h-4"></i></a></template>
                                            <template x-if="!item.catalogSlug"><span class="p-1.5 rounded-md text-slate-300" title="Belum terbit di katalog portal"><i data-lucide="search" class="w-4 h-4"></i></span></template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pagination --}}
            <template x-if="totalPages > 1">
                <div class="flex items-center justify-between gap-3 mt-6 mb-2">
                    <button @click="goPage(page - 1)" :disabled="page <= 1" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"><i data-lucide="chevron-left" class="w-3.5 h-3.5"></i><span>Sebelumnya</span></button>
                    <span class="text-xs text-slate-500 flex items-center gap-1.5"><i data-lucide="info" class="w-3 h-3 text-slate-400"></i>Halaman <strong class="text-slate-800" x-text="page"></strong> dari <span x-text="totalPages"></span></span>
                    <button @click="goPage(page + 1)" :disabled="page >= totalPages" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"><span>Berikutnya</span><i data-lucide="chevron-right" class="w-3.5 h-3.5"></i></button>
                </div>
            </template>
        </div>
    </template>

    {{-- Detail Modal --}}
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-in" @click.self="detailOpen = false">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-in">
            <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4 bg-slate-50/50">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 mb-2">
                        <i data-lucide="calendar" class="w-3 h-3 text-emerald-700"></i><span>Jadwal: <span x-text="detailItem?.scheduleRaw || 'Belum dijadwalkan'"></span></span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug" x-text="detailItem?.title"></h3>
                </div>
                <button @click="detailOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-6 overflow-y-auto thin-scroll space-y-5 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200/70 text-xs">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="building-2" class="w-4 h-4 text-slate-500 shrink-0 mt-0.5"></i>
                        <div><div class="text-slate-500 font-medium">Produsen Data</div><div class="text-slate-800 font-semibold mt-0.5" x-text="detailItem?.producer"></div></div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                        <div><div class="text-slate-500 font-medium">Klasifikasi Data</div><div class="text-emerald-700 font-semibold mt-0.5" x-text="detailItem?.classification || 'Tidak Disebutkan di sumber'"></div></div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="layers" class="w-4 h-4 text-slate-500 shrink-0 mt-0.5"></i>
                        <div><div class="text-slate-500 font-medium">Periodisasi &amp; Satuan</div><div class="text-slate-800 font-semibold mt-0.5" x-text="(detailItem?.periodicity || 'Tidak Disebutkan') + ' • Satuan: ' + (detailItem?.unit || '-')"></div></div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="tag" class="w-4 h-4 text-slate-500 shrink-0 mt-0.5"></i>
                        <div><div class="text-slate-500 font-medium">Bidang Urusan</div><div class="text-slate-800 font-semibold mt-0.5" x-text="detailItem?.sector || '-'"></div></div>
                    </div>
                    <template x-if="detailRefs().ddd || detailRefs().ddp || detailRefs().kodeStandar">
                        <div class="flex items-start gap-2.5 sm:col-span-2">
                            <i data-lucide="book-open" class="w-4 h-4 text-slate-500 shrink-0 mt-0.5"></i>
                            <div>
                                <div class="text-slate-500 font-medium">Referensi Resmi (E-Walidata)</div>
                                <div class="text-slate-800 font-semibold mt-0.5 flex flex-wrap gap-x-4 gap-y-1">
                                    <template x-if="detailRefs().ddd"><span x-text="'ID DDD: ' + detailRefs().ddd"></span></template>
                                    <template x-if="detailRefs().ddp"><span x-text="'ID DDP: ' + detailRefs().ddp"></span></template>
                                    <template x-if="detailRefs().kodeStandar"><span x-text="'Kode Standar: ' + detailRefs().kodeStandar"></span></template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <template x-if="detailDefinition()">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5"><i data-lucide="book-open" class="w-3.5 h-3.5 text-slate-600"></i><span>Definisi Operasional</span></h4>
                        <p class="text-slate-700 text-xs sm:text-sm leading-relaxed p-3.5 bg-slate-50/50 rounded-xl border border-slate-100" x-text="detailDefinition()"></p>
                    </div>
                </template>
                <template x-if="detailConcept()">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Konsep</h4>
                        <p class="text-slate-700 text-xs sm:text-sm leading-relaxed p-3.5 bg-slate-50/50 rounded-xl border border-slate-100" x-text="detailConcept()"></p>
                    </div>
                </template>
            </div>
            <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-3">
                <button @click="detailOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition cursor-pointer">Tutup</button>
                <template x-if="detailItem?.catalogSlug">
                    <a :href="'/dataset/' + detailItem.catalogSlug" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-semibold rounded-lg transition shadow-xs"><span>Buka Dataset di Katalog</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
                </template>
                <template x-if="!detailItem?.catalogSlug">
                    <button type="button" @click="detailOpen = false; openRequestModal(detailItem)" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-lg transition cursor-pointer">
                        <i data-lucide="bell" class="w-3.5 h-3.5"></i><span>Ajukan Permintaan / Notifikasi Rilis</span>
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- Data Request Modal --}}
    <div x-show="requestOpen" x-cloak @click.self="requestOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs animate-in">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-xl bg-emerald-100 text-emerald-700"><i data-lucide="send" class="w-4 h-4"></i></div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ajukan Permintaan Data</h3>
                        <p class="text-xs text-slate-500">Sampaikan kebutuhan data atau permintaan notifikasi rilis ke Walidata</p>
                    </div>
                </div>
                <button @click="requestOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form @submit.prevent="submitDataRequest()" class="p-6 space-y-4 overflow-y-auto text-xs">
                <div x-show="requestSuccess" x-cloak class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
                    <div class="font-bold text-sm">Permintaan Berhasil Dikirim!</div>
                    <p>Nomor tiket Anda: <strong class="font-mono" x-text="requestTicket"></strong>. Tim Walidata akan menindaklanjuti dan menghubungi Anda melalui email.</p>
                </div>
                <div x-show="requestError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-medium" x-text="requestError"></div>
                <div x-show="!requestSuccess" class="space-y-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Judul / Indikator Data yang Dibutuhkan *</label>
                        <input type="text" required x-model="requestForm.subject" placeholder="Contoh: Data Produksi Perikanan Tangkap Kab. Ketapang 2024" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" required x-model="requestForm.requester_name" placeholder="Nama Anda" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                            <input type="email" required x-model="requestForm.requester_email" placeholder="nama@instansi.go.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Instansi / Kampus / Organisasi</label>
                        <input type="text" x-model="requestForm.organization" placeholder="Contoh: Bappeda / Mahasiswa Untan / Peneliti" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Rincian Kebutuhan Data &amp; Tujuan Penggunaan *</label>
                        <textarea required rows="3" x-model="requestForm.description" placeholder="Jelaskan rentang tahun, cakupan wilayah, dan tujuan penggunaan data..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="requestOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="requestSubmitting" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold transition cursor-pointer" x-text="requestSubmitting ? 'Mengirim...' : 'Kirim Permintaan'"></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__RELEASE__ = {!! js_json([
    'firstPage' => $firstPage,
    'stats' => $stats,
    'producers' => $producers,
    'periodicities' => $periodicities,
    'monthNames' => $monthNames,
    'currentMonth' => $currentMonth,
    'currentMonthName' => $currentMonthName,
]) !!};
</script>
@endpush
