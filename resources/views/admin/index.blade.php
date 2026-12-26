@extends('layouts.admin')

@section('title', 'Konsol Administrator & Manajemen Web - Satu Data Kalimantan Barat')

@php
    $tabs = [
        ['id' => 'overview', 'label' => 'Ikhtisar Sistem', 'desc' => 'Ringkasan statistik metrik, kesehatan sistem, & aktivitas', 'icon' => 'layout-dashboard', 'count' => null],
        ['id' => 'datasets', 'label' => 'Manajemen Dataset', 'desc' => 'Kurasi katalog, metadata SDI, & penentuan featured', 'icon' => 'database', 'count' => count($adminDatasets)],
        ['id' => 'ingestion', 'label' => 'Ingestion Data OPD', 'desc' => 'Unggah & validasi batch data deret waktu CSV/Excel', 'icon' => 'upload-cloud', 'count' => null],
        ['id' => 'topics', 'label' => 'Topik Urusan', 'desc' => 'Taksonomi urusan pemerintahan & pengelompokan sektor', 'icon' => 'folder-tree', 'count' => count($topics)],
        ['id' => 'logs', 'label' => 'Log & Audit Trail', 'desc' => 'Rekam jejak transaksi ingestion & kurasi pengelola', 'icon' => 'clipboard-list', 'count' => count($importLogs)],
    ];
    $activeTabDef = collect($tabs)->firstWhere('id', $currentTab) ?? $tabs[0];
    $roleBadge = match ($officer['role'] ?? '') {
        'superadmin' => ['label' => 'Superadmin', 'class' => 'bg-purple-100 text-purple-800'],
        'walidata_diskominfo' => ['label' => 'Walidata & TIK', 'class' => 'bg-emerald-100 text-emerald-800'],
        'koordinator_bapperida' => ['label' => 'Bapperida & Makro', 'class' => 'bg-indigo-100 text-indigo-800'],
        'pembina_bps' => ['label' => 'Pembina BPS', 'class' => 'bg-amber-100 text-amber-800'],
        default => ['label' => 'Produsen OPD', 'class' => 'bg-blue-100 text-blue-800'],
    };
    $featuredCount = count(array_filter($adminDatasets, fn ($d) => ! empty($d['is_featured'])));
    $recentLogs = array_slice($importLogs, 0, 4);
    $tabTitle = $activeTabDef['label'];
@endphp

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 flex font-sans antialiased" x-data="{ mobileOpen: false }">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-[260px] bg-white border-r border-slate-200 flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0 lg:relative lg:z-auto" :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div>
            <div class="h-16 flex items-center justify-between border-b border-slate-200/80 px-3.5">
                <a href="/admin" class="flex items-center gap-2.5 min-w-0 group">
                    <div class="w-9 h-9 rounded-xl bg-emerald-700 text-white flex items-center justify-center font-black text-sm shrink-0 shadow-xs"><i data-lucide="shield-check" class="w-5 h-5 text-emerald-200"></i></div>
                    <div class="min-w-0">
                        <div class="font-extrabold text-slate-900 text-sm tracking-tight truncate leading-tight flex items-center gap-1.5">
                            <span>SATU DATA</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">ADMIN</span>
                        </div>
                        <div class="text-[10px] text-slate-500 font-semibold truncate">Kalimantan Barat</div>
                    </div>
                </a>
                <button @click="mobileOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>

            <div class="p-3.5 space-y-3">
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">{{ strtoupper(mb_substr($officer['name'] ?? 'A', 0, 1)) }}</div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">{{ $officer['name'] ?? '-' }}</div>
                            <div class="text-[10px] text-slate-500 truncate">{{ $officer['role_title'] ?? $officer['organization_name'] ?? '' }}</div>
                        </div>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $roleBadge['class'] }}">{{ $roleBadge['label'] }}</span>
                        <span class="text-[9px] font-mono text-slate-400 truncate">{{ $officer['organization_slug'] ?? '' }}</span>
                    </div>
                </div>

                <nav class="space-y-1">
                    @foreach ($tabs as $tab)
                        <a href="/admin?tab={{ $tab['id'] }}" class="flex items-start gap-2.5 px-3 py-2.5 rounded-xl transition {{ $currentTab === $tab['id'] ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                            <i data-lucide="{{ $tab['icon'] }}" class="w-4 h-4 mt-0.5 shrink-0 {{ $currentTab === $tab['id'] ? 'text-white' : 'text-slate-400' }}"></i>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold truncate">{{ $tab['label'] }}</span>
                                    @if ($tab['count'] !== null)
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $currentTab === $tab['id'] ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600' }}">{{ $tab['count'] }}</span>
                                    @endif
                                </span>
                                <span class="block text-[10px] mt-0.5 leading-snug {{ $currentTab === $tab['id'] ? 'text-emerald-100' : 'text-slate-400' }}">{{ $tab['desc'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>

        <div class="p-3.5 border-t border-slate-200/80 space-y-2">
            <a href="/" target="_blank" class="flex items-center justify-center gap-2 w-full px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i><span>Lihat Portal Publik</span>
            </a>
            <form method="POST" action="/admin/logout">
                @csrf
                <button type="submit" class="flex items-center justify-center gap-2 w-full px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition cursor-pointer">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i><span>Keluar dari Konsol</span>
                </button>
            </form>
        </div>
    </aside>

    <div x-show="mobileOpen" x-cloak @click="mobileOpen = false" class="fixed inset-0 bg-slate-900/50 z-30 lg:hidden"></div>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 sm:px-6 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="mobileOpen = true" class="lg:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100"><i data-lucide="menu" class="w-5 h-5"></i></button>
                <div class="min-w-0">
                    <div class="text-sm font-extrabold text-slate-900 truncate">{{ $tabTitle }}</div>
                    <div class="text-[11px] text-slate-500 truncate hidden sm:block">{{ $activeTabDef['desc'] }}</div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Basis Data PostgreSQL Lokal Terkoneksi
                </span>
                <span class="hidden sm:inline-flex text-[10px] font-mono font-bold text-slate-600 bg-slate-100 px-2 py-1 rounded-lg border border-slate-200">{{ $officer['nip'] ?? '' }}</span>
            </div>
        </header>

        <main class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-1 space-y-6">
            {{-- ================= TAB OVERVIEW ================= --}}
            @if ($currentTab === 'overview')
                <div class="space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs hover:border-emerald-500/40 transition">
                            <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Total Indikator Terdata</span><div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><i data-lucide="database" class="w-4 h-4"></i></div></div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight">{{ $stats['totalIndicators'] }}</div>
                            <div class="text-[11px] text-emerald-700 font-semibold mt-2 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span><span>{{ $featuredCount }} Indikator Unggulan Beranda</span></div>
                        </div>
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs hover:border-teal-500/40 transition">
                            <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Record Deret Waktu</span><div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center border border-teal-100"><i data-lucide="activity" class="w-4 h-4"></i></div></div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight">{{ number_format($stats['totalRecords'], 0, ',', '.') }}</div>
                            <div class="text-[11px] text-teal-700 font-semibold mt-2 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span><span>{{ $periodLabel }}</span></div>
                        </div>
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs hover:border-cyan-500/40 transition">
                            <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">OPD Produsen Data</span><div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-700 flex items-center justify-center border border-cyan-100"><i data-lucide="building-2" class="w-4 h-4"></i></div></div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight">{{ $stats['totalOPD'] }} Instansi</div>
                            <div class="text-[11px] text-cyan-700 font-semibold mt-2 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-cyan-600"></span><span>Dinas, Badan &amp; Biro Pemprov</span></div>
                        </div>
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs hover:border-amber-500/40 transition">
                            <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Cakupan Wilayah</span><div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center border border-amber-100"><i data-lucide="map-pin" class="w-4 h-4"></i></div></div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight">{{ $stats['totalRegions'] }} Wilayah</div>
                            <div class="text-[11px] text-amber-700 font-semibold mt-2 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span><span>1 Provinsi + 14 Kab/Kota</span></div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 text-white rounded-3xl p-6 sm:p-7 shadow-sm border border-emerald-800/40">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                            <div class="space-y-2 max-w-2xl">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold border border-emerald-400/30"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i><span>Standar Tata Kelola Data Perpres No. 39/2019</span></div>
                                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">Pusat Integrasi Satu Data Kalimantan Barat</h2>
                                <p class="text-xs sm:text-sm text-slate-300 font-light leading-relaxed">Konsol ini menghubungkan seluruh siklus data pembangunan daerah: mulai dari verifikasi metadata standar SDI (MSIND), validasi kode wilayah BPS 6100–6114, hingga publikasi deret waktu terstruktur bagi pembuat kebijakan dan publik.</p>
                            </div>
                            <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-3.5 text-xs">
                                    <div class="flex items-center gap-2 font-semibold text-white"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span><span>Basis Data PostgreSQL Terkoneksi</span></div>
                                    <div class="text-[11px] text-slate-300 mt-1">Skema &amp; data hasil migrasi Supabase</div>
                                </div>
                                <a href="/admin?tab=ingestion" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shadow-sm"><i data-lucide="upload-cloud" class="w-4 h-4"></i><span>Mulai Ingestion Data Baru</span></a>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><i data-lucide="sparkles" class="w-4 h-4"></i></div>
                                    <div><h3 class="text-sm font-bold text-slate-900">Aksi Cepat Pengelola</h3><p class="text-[11px] text-slate-500">Jalan pintas alur operasional utama</p></div>
                                </div>
                                <div class="space-y-2.5">
                                    <a href="/admin?tab=ingestion" class="w-full p-3 rounded-2xl border border-slate-200 hover:border-emerald-500/80 hover:bg-emerald-50/50 transition text-left flex items-center justify-between group">
                                        <div class="flex items-center gap-3"><div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center"><i data-lucide="upload-cloud" class="w-4 h-4"></i></div><div><div class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 transition">Unggah Deret Waktu OPD</div><div class="text-[10px] text-slate-500">Impor CSV standar Tidy Data</div></div></div>
                                        <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400 group-hover:text-emerald-700 transition"></i>
                                    </a>
                                    <a href="/admin?tab=datasets" class="w-full p-3 rounded-2xl border border-slate-200 hover:border-emerald-500/80 hover:bg-emerald-50/50 transition text-left flex items-center justify-between group">
                                        <div class="flex items-center gap-3"><div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center"><i data-lucide="database" class="w-4 h-4"></i></div><div><div class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 transition">Kurasi &amp; Status Unggulan</div><div class="text-[10px] text-slate-500">Pilih dataset sorotan beranda</div></div></div>
                                        <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400 group-hover:text-emerald-700 transition"></i>
                                    </a>
                                    <a href="/admin?tab=topics" class="w-full p-3 rounded-2xl border border-slate-200 hover:border-emerald-500/80 hover:bg-emerald-50/50 transition text-left flex items-center justify-between group">
                                        <div class="flex items-center gap-3"><div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center"><i data-lucide="folder-tree" class="w-4 h-4"></i></div><div><div class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 transition">Topik Urusan Pemerintahan</div><div class="text-[10px] text-slate-500">{{ count($topics) }} sektor urusan aktif</div></div></div>
                                        <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400 group-hover:text-emerald-700 transition"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-1.5"><i data-lucide="file-check-2" class="w-4 h-4 text-emerald-600 shrink-0"></i><span>Format baku data: Tidy Data &amp; BPS Kode 6100–6114</span></div>
                        </div>

                        <div class="lg:col-span-2 bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center border border-slate-200"><i data-lucide="clipboard-list" class="w-4 h-4"></i></div>
                                    <div><h3 class="text-sm font-bold text-slate-900">Aktivitas Ingestion Terbaru</h3><p class="text-[11px] text-slate-500">Rekam jejak pemutakhiran data oleh produsen data</p></div>
                                </div>
                                <a href="/admin?tab=logs" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Lihat semua</a>
                            </div>
                            @if (count($recentLogs) === 0)
                                <div class="p-8 text-center text-xs text-slate-500">Belum ada aktivitas ingestion tercatat.</div>
                            @else
                                <div class="divide-y divide-slate-100">
                                    @foreach ($recentLogs as $log)
                                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900 truncate">{{ $log['dataset_title'] ?? 'Dataset' }}</div>
                                                <div class="text-[11px] text-slate-500 truncate">{{ $log['filename'] }} &bull; {{ $log['uploaded_by'] }}</div>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span class="text-[11px] font-mono font-bold text-emerald-700">+{{ $log['inserted_rows'] }} baris</span>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ ($log['verification_status'] ?? '') === 'verified' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">{{ ($log['verification_status'] ?? '') === 'verified' ? 'Terverifikasi' : 'Menunggu Review' }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- ================= TAB DATASETS ================= --}}
            @if ($currentTab === 'datasets')
                <div class="space-y-4" x-data="adminDatasets">
                    <div x-show="notice" x-cloak class="px-4 py-3 rounded-2xl text-xs flex flex-wrap items-center justify-between gap-2 border" :class="notice?.ok ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                        <span x-text="notice?.text"></span>
                        <button @click="notice = null" class="text-slate-400 hover:text-slate-600">&times;</button>
                    </div>

                    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs flex flex-col md:flex-row items-center gap-3">
                        <div class="relative flex-1 w-full">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                            <input type="text" x-model="searchQuery" placeholder="Cari nama indikator, dinas produsen data, atau kata kunci..." class="w-full bg-slate-50 border border-slate-200/80 rounded-xl pl-10 pr-9 py-2 text-xs text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-600 focus:bg-white font-medium transition">
                            <button x-show="searchQuery" x-cloak @click="searchQuery = ''" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto">
                            <select x-model="selectedTopic" class="flex-1 md:flex-initial max-w-full bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-600 cursor-pointer font-medium">
                                <option value="all">Semua Topik ({{ count($topics) }})</option>
                                @foreach ($topics as $t)<option value="{{ $t['slug'] }}">{{ $t['name'] }}</option>@endforeach
                            </select>
                            <select x-model="selectedOrg" class="flex-1 md:flex-initial max-w-full md:max-w-[220px] bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-600 cursor-pointer font-medium truncate">
                                <option value="all">Semua OPD ({{ count($organizations) }})</option>
                                @foreach ($organizations as $o)<option value="{{ $o['slug'] }}">{{ $o['name'] }}</option>@endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500 px-1 bg-white p-3.5 rounded-2xl border border-slate-200/80">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span>Menampilkan <strong class="text-slate-800 font-bold" x-text="filtered.length"></strong> dari {{ count($adminDatasets) }} tabel statistik</span>
                            <span class="text-slate-300 hidden sm:inline">&bull;</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200 text-[11px]"><i data-lucide="star" class="w-3 h-3 fill-amber-500 text-amber-500"></i><span><span x-text="featuredTotal"></span> Indikator Strategis</span></span>
                        </div>
                        @if ($canCurate)
                            <button @click="openCreateModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer self-start sm:self-auto">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Buat Tabel Statistik Baru</span>
                            </button>
                        @else
                            <span class="text-[11px] text-slate-400">Menampilkan katalog tabel. Klik <strong>Ingestion</strong> untuk memperbarui data instansi Anda.</span>
                        @endif
                    </div>

                    <div class="bg-white border border-slate-200/90 rounded-3xl overflow-hidden shadow-xs">
                        <div class="sm:hidden flex items-center justify-between text-[11px] text-slate-500 px-4 py-2 bg-slate-50 border-b border-slate-200">
                            <span>Geser tabel ke samping untuk melihat aksi manajemen</span>
                            <span class="font-semibold text-emerald-700">→</span>
                        </div>
                        <div class="overflow-x-auto thin-scroll">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50/90 text-slate-600 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                                    <tr><th class="py-3 px-4">Indikator Dataset</th><th class="py-3 px-4">OPD Produsen</th><th class="py-3 px-4">Topik Urusan</th><th class="py-3 px-4 text-center">Status Beranda</th><th class="py-3 px-4 text-center">Record Deret Waktu</th><th class="py-3 px-4 text-right">Aksi Manajemen</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-if="filtered.length === 0">
                                        <tr><td colspan="6" class="py-12 text-center text-slate-500"><i data-lucide="database" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i><div class="text-sm font-bold text-slate-700">Tidak Ada Dataset Ditemukan</div><div class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter OPD &amp; Topik.</div></td></tr>
                                    </template>
                                    <template x-for="d in paginated" :key="d.id">
                                        <tr class="hover:bg-slate-50/80 transition group">
                                            <td class="py-3.5 px-4 font-semibold text-slate-900 max-w-[320px]">
                                                <div class="line-clamp-1 font-bold text-slate-900 group-hover:text-emerald-700 transition" x-text="d.title"></div>
                                                <div class="text-[11px] text-slate-400 font-mono mt-0.5 truncate"><span x-text="d.slug"></span> &bull; <span class="text-emerald-700 font-semibold" x-text="d.unit"></span></div>
                                            </td>
                                            <td class="py-3.5 px-4 text-slate-600 max-w-[200px]"><span class="line-clamp-1 font-medium" x-text="d.organization?.name"></span></td>
                                            <td class="py-3.5 px-4"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold" x-text="d.topic?.name || 'Umum'"></span></td>
                                            <td class="py-3.5 px-4 text-center">
                                                @if ($canCurate)
                                                    <button @click="toggleFeatured(d)" :disabled="savingId === d.id" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold border transition cursor-pointer shadow-2xs disabled:opacity-50" :class="d.is_featured ? 'bg-amber-50 text-amber-800 border-amber-300 hover:bg-amber-100' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'">
                                                        <i data-lucide="star" class="w-3.5 h-3.5" :class="d.is_featured ? 'fill-amber-500 text-amber-500' : 'text-slate-400'"></i>
                                                        <span x-text="savingId === d.id ? 'Menyimpan...' : (d.is_featured ? 'Unggulan Beranda' : 'Jadikan Unggulan')"></span>
                                                    </button>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border" :class="d.is_featured ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-50 text-slate-500 border-slate-200'" x-text="d.is_featured ? 'Unggulan' : 'Standar'"></span>
                                                @endif
                                            </td>
                                            <td class="py-3.5 px-4 text-center"><span class="font-mono font-bold text-slate-700" x-text="fmtNumber(d.records_count, 0)"></span> <span class="text-[10px] text-slate-400">baris</span></td>
                                            <td class="py-3.5 px-4 text-right">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a :href="'/dataset/' + d.slug" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-[11px]"><i data-lucide="eye" class="w-3.5 h-3.5"></i><span>Lihat</span></a>
                                                    @if ($canCurate)
                                                        <button @click="openEditModal(d)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-semibold text-[11px] cursor-pointer"><i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i><span>Desain Tabel</span></button>
                                                    @endif
                                                    <a :href="'/admin?tab=ingestion&dataset=' + d.slug" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-semibold text-[11px]"><i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i><span>Input Data</span></a>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div x-show="totalPages > 1" x-cloak class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white border border-slate-200/90 rounded-2xl px-4 py-3 text-xs text-slate-600 shadow-xs">
                        <span>Halaman <strong class="text-slate-900" x-text="safePage"></strong> dari <strong class="text-slate-900" x-text="totalPages"></strong> (<span x-text="filtered.length"></span> tabel)</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="page = Math.max(1, safePage - 1)" :disabled="safePage <= 1" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 disabled:opacity-40 font-semibold transition cursor-pointer">Sebelumnya</button>
                            <button type="button" @click="page = Math.min(totalPages, safePage + 1)" :disabled="safePage >= totalPages" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 disabled:opacity-40 font-semibold transition cursor-pointer">Berikutnya</button>
                        </div>
                    </div>

                    {{-- MODAL BUAT / EDIT TABEL STATISTIK & DESAIN TAMPILAN BPS --}}
                    <div x-show="editorOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" @click.self="editorOpen = false">
                        <form @submit.prevent="saveEditor()" class="bg-white border border-slate-200 rounded-3xl max-w-4xl w-full p-6 space-y-5 shadow-2xl my-8 max-h-[90vh] overflow-y-auto">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="font-extrabold text-slate-900 text-base" x-text="editorMode === 'create' ? 'Buat Tabel Statistik / Indikator Baru' : 'Pengaturan Desain Tabel & Metadata SDI'"></h3>
                                    <p class="text-[11px] text-slate-500">Atur identitas indikator, metadata SDI, dan pola tampilan tabel publik gaya BPS.</p>
                                </div>
                                <button type="button" @click="editorOpen = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
                                {{-- Kolom Kiri: Identitas & Metadata SDI --}}
                                <div class="space-y-3">
                                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">1. Identitas &amp; Metadata SDI</div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Judul Tabel Statistik / Indikator *</label>
                                        <input type="text" required x-model="form.title" @input="suggestSlug()" placeholder="Contoh: Angka Harapan Hidup menurut Kabupaten/Kota" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white">
                                    </div>
                                    <div x-show="editorMode === 'create'">
                                        <label class="block font-semibold text-slate-700 mb-1">Slug URL (otomatis jika kosong)</label>
                                        <input type="text" x-model="form.slug" placeholder="angka-harapan-hidup-kalbar" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono text-slate-900 outline-none focus:border-emerald-600 focus:bg-white">
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">OPD Produsen *</label>
                                            <select required x-model="form.organization_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-emerald-600">
                                                <option value="">Pilih OPD...</option>
                                                @foreach ($organizations as $o)<option value="{{ $o['id'] }}">{{ $o['name'] }}</option>@endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Topik Urusan *</label>
                                            <select required x-model="form.topic_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-emerald-600">
                                                <option value="">Pilih Topik...</option>
                                                @foreach ($topics as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }}</option>@endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Satuan *</label>
                                            <input type="text" required x-model="form.unit" placeholder="Persen / Ton / Jiwa" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Frekuensi</label>
                                            <select x-model="form.frequency" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-emerald-600">
                                                <option value="tahunan">Tahunan</option>
                                                <option value="semesteran">Semesteran</option>
                                                <option value="kuartalan">Kuartalan</option>
                                                <option value="bulanan">Bulanan</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Polaritas</label>
                                            <select x-model="form.polarity" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-emerald-600">
                                                <option value="positive">Positif (Naik = Baik)</option>
                                                <option value="negative">Negatif (Turun = Baik)</option>
                                                <option value="neutral">Netral</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Deskripsi &amp; Definisi Operasional</label>
                                        <textarea rows="2" x-model="form.description" placeholder="Penjelasan ringkas mengenai cakupan dan definisi indikator..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white resize-none"></textarea>
                                    </div>
                                    <div x-show="editorMode === 'create'" class="space-y-1.5">
                                        <label class="block font-semibold text-slate-700">Kategori / Disagregasi (Opsional, pisahkan koma)</label>
                                        <input type="text" x-model="form.categoriesText" placeholder="Contoh: L:Laki-laki, P:Perempuan, TOTAL:Jumlah" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono text-[11px] text-slate-900 outline-none focus:border-emerald-600 focus:bg-white">
                                        <p class="text-[10px] text-slate-400">Format: <span class="font-mono">KODE:Nama Kategori</span>. Kosongkan jika indikator tidak punya rincian kategori.</p>
                                    </div>
                                </div>

                                {{-- Kolom Kanan: Desain Tampilan Tabel Publik (Gaya BPS) --}}
                                <div class="space-y-3 bg-slate-50/90 p-4 rounded-2xl border border-slate-200/80">
                                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-800">2. Desain Tampilan Tabel Publik (Gaya BPS)</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Pola Matriks Default</label>
                                            <select x-model="form.presentation.layout" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-indigo-600">
                                                <option value="region_by_year">Wilayah &times; Tahun (Standar BPS)</option>
                                                <option value="region_by_category">Wilayah &times; Kategori</option>
                                                <option value="category_by_year">Kategori &times; Tahun (Non-Spasial)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Tab Pertama Saat Dibuka</label>
                                            <select x-model="form.presentation.default_tab" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-slate-800 outline-none focus:border-indigo-600">
                                                <option value="table">Tabel Statistik (Gaya BPS)</option>
                                                <option value="chart">Grafik Tren</option>
                                                <option value="map">Peta Tematik</option>
                                                <option value="ranking">Peringkat Daerah</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Baris Provinsi</label>
                                            <select x-model="form.presentation.province_position" class="w-full bg-white border border-slate-200 rounded-xl px-2 py-2 text-slate-800 outline-none focus:border-indigo-600">
                                                <option value="bottom">Di Bawah (BPS)</option>
                                                <option value="top">Di Atas</option>
                                                <option value="hidden">Sembunyikan</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Urutan Baris</label>
                                            <select x-model="form.presentation.row_sort" class="w-full bg-white border border-slate-200 rounded-xl px-2 py-2 text-slate-800 outline-none focus:border-indigo-600">
                                                <option value="bps_code">Kode BPS</option>
                                                <option value="name_asc">Nama A–Z</option>
                                                <option value="latest_desc">Tertinggi</option>
                                                <option value="latest_asc">Terendah</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Desimal</label>
                                            <select x-model.number="form.presentation.decimals" class="w-full bg-white border border-slate-200 rounded-xl px-2 py-2 text-slate-800 outline-none focus:border-indigo-600">
                                                <option :value="0">0 (Bulat)</option>
                                                <option :value="1">1 angka</option>
                                                <option :value="2">2 angka</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Catatan Kaki Tabel (Footnote)</label>
                                        <input type="text" x-model="form.presentation.footnote" placeholder="Contoh: Sumber Susenas Maret; tanda ** angka sementara." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-slate-900 outline-none focus:border-indigo-600">
                                    </div>
                                    <div class="pt-1">
                                        <div class="font-semibold text-slate-700 mb-1.5">Komponen Visualisasi yang Ditampilkan di Publik:</div>
                                        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                                            <label class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer"><input type="checkbox" x-model="form.presentation.show_chart" class="accent-emerald-600"><span>Grafik Tren</span></label>
                                            <label class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer"><input type="checkbox" x-model="form.presentation.show_map" class="accent-emerald-600"><span>Peta Choropleth</span></label>
                                            <label class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer"><input type="checkbox" x-model="form.presentation.show_ranking" class="accent-emerald-600"><span>Peringkat 14 Daerah</span></label>
                                            <label class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer"><input type="checkbox" x-model="form.presentation.show_compare" class="accent-emerald-600"><span>Head-to-Head</span></label>
                                            <label class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer col-span-2"><input type="checkbox" x-model="form.presentation.show_narrative" class="accent-emerald-600"><span>Ringkasan Narasi Otomatis (NLG)</span></label>
                                        </div>
                                    </div>

                                    {{-- Mini Live Preview Pola Tabel --}}
                                    <div class="bg-white rounded-xl border border-slate-200 p-2.5">
                                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1.5">Pratinjau Struktur Tabel Publik</div>
                                        <table class="w-full text-[10px] border-collapse">
                                            <thead>
                                                <tr class="bg-slate-900 text-white">
                                                    <th class="py-1 px-2 text-left" x-text="form.presentation.layout === 'category_by_year' ? 'Kategori' : 'Kabupaten/Kota'"></th>
                                                    <th class="py-1 px-2 text-right" x-text="form.presentation.layout === 'region_by_category' ? 'Kat. A' : '2024'"></th>
                                                    <th class="py-1 px-2 text-right" x-text="form.presentation.layout === 'region_by_category' ? 'Kat. B' : '2025'"></th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <tr x-show="form.presentation.province_position === 'top' && form.presentation.layout !== 'category_by_year'" class="bg-emerald-50 font-bold text-emerald-900"><td class="py-1 px-2">6100 Kalbar</td><td class="py-1 px-2 text-right" x-text="(71.25).toFixed(form.presentation.decimals)"></td><td class="py-1 px-2 text-right" x-text="(72.40).toFixed(form.presentation.decimals)"></td></tr>
                                                <tr><td class="py-1 px-2 text-slate-700" x-text="form.presentation.layout === 'category_by_year' ? 'Kategori 1' : '6101 Sambas'"></td><td class="py-1 px-2 text-right" x-text="(69.12).toFixed(form.presentation.decimals)"></td><td class="py-1 px-2 text-right" x-text="(70.05).toFixed(form.presentation.decimals)"></td></tr>
                                                <tr><td class="py-1 px-2 text-slate-700" x-text="form.presentation.layout === 'category_by_year' ? 'Kategori 2' : '6171 Pontianak'"></td><td class="py-1 px-2 text-right" x-text="(78.44).toFixed(form.presentation.decimals)"></td><td class="py-1 px-2 text-right" x-text="(79.10).toFixed(form.presentation.decimals)"></td></tr>
                                                <tr x-show="form.presentation.province_position === 'bottom' && form.presentation.layout !== 'category_by_year'" class="bg-emerald-50 font-bold text-emerald-900"><td class="py-1 px-2">6100 Kalbar</td><td class="py-1 px-2 text-right" x-text="(71.25).toFixed(form.presentation.decimals)"></td><td class="py-1 px-2 text-right" x-text="(72.40).toFixed(form.presentation.decimals)"></td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                <button type="button" @click="editorOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                                <button type="submit" :disabled="editorSaving" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs disabled:opacity-50 cursor-pointer" x-text="editorSaving ? 'Menyimpan...' : (editorMode === 'create' ? 'Buat Tabel Statistik' : 'Simpan Desain & Metadata')"></button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- ================= TAB INGESTION ================= --}}
            @if ($currentTab === 'ingestion')
                <div class="space-y-6" x-data="adminIngestion">
                    <div class="border rounded-3xl p-5 shadow-xs transition" :class="isAllowed ? 'bg-emerald-50/80 border-emerald-200 text-emerald-950' : 'bg-rose-50/80 border-rose-200 text-rose-950'">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center font-bold shrink-0 shadow-2xs" :class="isAllowed ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'">
                                <i data-lucide="shield-check" class="w-6 h-6" x-show="isAllowed"></i>
                                <i data-lucide="shield-alert" class="w-6 h-6" x-show="!isAllowed" x-cloak></i>
                            </div>
                            <div>
                                <div class="font-extrabold text-sm flex flex-wrap items-center gap-2">
                                    <span x-text="isAllowed ? 'Wewenang Operator Terverifikasi' : 'Peringatan Batasan Hak Akses Produsen Data'"></span>
                                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full" :class="isAllowed ? 'bg-emerald-200/70 text-emerald-900' : 'bg-rose-200/70 text-rose-900'" x-text="officer?.role_title || officer?.role || ''"></span>
                                </div>
                                <p class="text-xs text-slate-600 mt-0.5">Operator aktif: <strong class="text-slate-900" x-text="officer?.name"></strong> &bull; <span class="font-medium" x-text="officer?.organization_name"></span><span x-show="!isAllowed" class="text-rose-700 block sm:inline sm:ml-1 font-semibold">(Wewenang akun terbatas pada lingkup urusan instansi yang bersangkutan)</span></p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="lg:col-span-2 bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2"><div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center"><i data-lucide="database" class="w-4 h-4"></i></div><h3 class="text-sm font-bold text-slate-900">Langkah 1: Pilih Tabel Statistik / Indikator Sasaran</h3></div>
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-xl cursor-pointer">
                                    <input type="checkbox" x-model="onlyOwnOrg" class="accent-emerald-600">
                                    <span>Hanya OPD Saya</span>
                                </label>
                            </div>
                            <div class="space-y-2">
                                <div class="relative">
                                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-3"></i>
                                    <input type="text" x-model="datasetSearch" placeholder="Ketik kata kunci untuk menyaring 567 tabel..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:bg-white">
                                </div>
                                <select x-model="selectedDatasetId" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:bg-white cursor-pointer font-medium">
                                    <template x-for="d in filteredDatasets" :key="d.id"><option :value="d.id" x-text="d.title + ' (' + (d.organization?.name || '-') + ')'"></option></template>
                                </select>
                                <div class="text-[11px] text-slate-400" x-text="filteredDatasets.length + ' tabel tersedia sesuai filter.'"></div>
                            </div>
                            <template x-if="selectedDataset">
                                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between"><span class="text-slate-500">Produsen Data Resmi:</span><span class="font-bold text-slate-900 text-right" x-text="selectedDataset.organization?.name"></span></div>
                                    <div class="flex items-center justify-between"><span class="text-slate-500">Satuan &amp; Frekuensi:</span><span class="font-mono font-bold text-emerald-700" x-text="selectedDataset.unit + ' • ' + selectedDataset.frequency"></span></div>
                                    <div class="flex items-center justify-between"><span class="text-slate-500">Kategori Disagregasi:</span><span class="text-slate-700 font-medium font-mono" x-text="(selectedDataset.categories || []).map(c => c.code).join(', ') || 'Tanpa kategori'"></span></div>
                                </div>
                            </template>
                        </div>

                        <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs flex flex-col justify-between">
                            <div>
                                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-teal-50 text-teal-700 flex items-center justify-center"><i data-lucide="file-spreadsheet" class="w-4 h-4"></i></div><h3 class="text-sm font-bold text-slate-900">Template Excel &amp; CSV</h3></div>
                                <p class="text-xs text-slate-500 leading-relaxed mt-1">Unduh berkas acuan resmi yang sudah terisi kode wilayah BPS (6100–6114). Mendukung <strong>.xlsx</strong> maupun CSV (koma/titik koma).</p>
                            </div>
                            <div class="pt-4 space-y-2">
                                <button @click="downloadExcelTemplate()" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-xs cursor-pointer"><i data-lucide="file-spreadsheet" class="w-4 h-4"></i><span>Unduh Template Excel (.xlsx)</span></button>
                                <button @click="downloadTemplate()" class="w-full py-2 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer"><i data-lucide="download" class="w-3.5 h-3.5"></i><span>Unduh Template CSV</span></button>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 2: MODE INPUT (GRID MATRIKS BPS vs UPLOAD FILE EXCEL/CSV) --}}
                    <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2"><div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center"><i data-lucide="table" class="w-4 h-4"></i></div><h3 class="text-sm font-bold text-slate-900">Langkah 2: Masukkan Data Terbaru</h3></div>
                            <div class="inline-flex bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                                <button type="button" @click="inputMode = 'grid'; loadGridRecords()" :class="inputMode === 'grid' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Input Cepat (Grid Matriks BPS)</button>
                                <button type="button" @click="inputMode = 'file'" :class="inputMode === 'file' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1.5 rounded-lg transition cursor-pointer">Unggah File Excel / CSV</button>
                            </div>
                        </div>

                        {{-- MODE A: GRID MATRIKS BPS --}}
                        <div x-show="inputMode === 'grid'" class="space-y-4">
                            <div class="flex flex-wrap items-center gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80 text-xs">
                                <div class="flex items-center gap-1.5">
                                    <label class="font-bold text-slate-600">Tahun:</label>
                                    <input type="number" min="2010" max="2035" x-model.number="gridYear" @change="loadGridRecords()" class="w-24 bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 font-mono font-bold text-slate-900 outline-none focus:border-emerald-600">
                                </div>
                                <div x-show="(selectedDataset?.categories || []).length > 0" class="flex items-center gap-1.5">
                                    <label class="font-bold text-slate-600">Kategori:</label>
                                    <select x-model="gridCategory" @change="loadGridRecords()" class="bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 font-semibold text-slate-800 outline-none focus:border-emerald-600">
                                        <template x-for="c in (selectedDataset?.categories || [])" :key="c.code"><option :value="c.code" x-text="c.code + ' - ' + c.name"></option></template>
                                    </select>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <label class="font-bold text-slate-600">Status:</label>
                                    <select x-model="gridStatus" class="bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 font-semibold text-slate-800 outline-none focus:border-emerald-600">
                                        <option value="provisional">Provisional (Sementara)</option>
                                        <option value="final">Final (Tetap)</option>
                                        <option value="estimasi">Estimasi</option>
                                    </select>
                                </div>
                                <span x-show="gridLoading" class="text-[11px] text-emerald-700 font-semibold animate-pulse">Memuat data existing...</span>
                            </div>

                            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-900 text-white text-[10px] uppercase tracking-wider">
                                        <tr><th class="py-2.5 px-4 w-24">Kode BPS</th><th class="py-2.5 px-4">Kabupaten / Kota</th><th class="py-2.5 px-4 w-56 text-right" x-text="'Nilai (' + (selectedDataset?.unit || '-') + ') — ' + gridYear"></th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="row in gridRows" :key="row.code">
                                            <tr :class="row.code === '6100' ? 'bg-emerald-50/70 font-bold' : 'hover:bg-slate-50'">
                                                <td class="py-2 px-4 font-mono text-slate-500" x-text="row.code"></td>
                                                <td class="py-2 px-4 text-slate-900" x-text="row.name"></td>
                                                <td class="py-1.5 px-4">
                                                    <input type="text" inputmode="decimal" x-model="row.value" placeholder="Kosongkan jika N/A" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-right font-mono font-bold text-slate-900 outline-none focus:border-emerald-600">
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <span class="text-[11px] text-slate-500">Mendukung koma desimal Indonesia (contoh <span class="font-mono">45,6</span>). Baris kosong tidak akan mengubah data.</span>
                                <button type="button" @click="commitGrid()" :disabled="isSubmitting || !isAllowed || gridFilledCount === 0" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan ' + gridFilledCount + ' Baris dari Grid'"></span>
                                </button>
                            </div>
                        </div>

                        {{-- MODE B: UNGGAH EXCEL / CSV --}}
                        <div x-show="inputMode === 'file'" x-cloak class="space-y-4">
                        <div class="border-2 border-dashed border-slate-300 hover:border-emerald-600 rounded-2xl p-8 text-center bg-slate-50/70 hover:bg-emerald-50/20 transition">
                            <input type="file" accept=".xlsx,.xls,.csv,.txt" id="admin-csv-upload-modular" @change="onFileUpload($event)" class="hidden">
                            <label for="admin-csv-upload-modular" class="cursor-pointer flex flex-col items-center gap-2.5">
                                <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center shadow-2xs"><i data-lucide="upload-cloud" class="w-6 h-6"></i></div>
                                <span class="text-sm font-extrabold text-slate-900">Pilih Berkas Excel (.xlsx) atau CSV dari Komputer Anda</span>
                                <span class="text-xs text-slate-500">Otomatis mendukung Excel (.xlsx/.xls), pemisah koma (,) maupun titik koma (;), dan koma desimal Indonesia.</span>
                                <span class="text-[11px] text-emerald-700 font-semibold" x-show="isParsing">Membaca &amp; memvalidasi berkas...</span>
                                <span class="text-[11px] text-slate-400" x-show="fileName && !isParsing" x-text="fileName ? 'Berkas terpilih: ' + fileName : ''"></span>
                            </label>
                        </div>

                        <template x-if="parsedRows.length > 0">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-slate-700">Pratinjau Baris:</span>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold" x-text="validCount + ' valid'"></span>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-800 border border-rose-200 font-bold" x-text="invalidCount + ' ditolak'"></span>
                                </div>
                                <div class="overflow-x-auto max-h-80 overflow-y-auto thin-scroll rounded-2xl border border-slate-200">
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-slate-50 sticky top-0 text-[10px] uppercase text-slate-500 border-b border-slate-200"><tr><th class="p-2.5">Baris</th><th class="p-2.5">Kode</th><th class="p-2.5">Wilayah</th><th class="p-2.5">Tahun</th><th class="p-2.5">Kategori</th><th class="p-2.5 text-right">Nilai</th><th class="p-2.5">Status</th><th class="p-2.5">Validasi</th></tr></thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="row in parsedRows" :key="row.line">
                                                <tr :class="row.isValid ? '' : 'bg-rose-50/60'">
                                                    <td class="p-2.5 font-mono text-slate-400" x-text="row.line"></td>
                                                    <td class="p-2.5 font-mono text-slate-600" x-text="row.region_code"></td>
                                                    <td class="p-2.5 text-slate-700" x-text="row.region_name"></td>
                                                    <td class="p-2.5 font-mono" x-text="row.year"></td>
                                                    <td class="p-2.5 font-mono" x-text="row.category || '-'"></td>
                                                    <td class="p-2.5 text-right font-mono font-bold" x-text="fmtNumber(row.value, 2)"></td>
                                                    <td class="p-2.5" x-text="row.status"></td>
                                                    <td class="p-2.5">
                                                        <template x-if="row.isValid"><span class="text-emerald-700 font-bold">OK</span></template>
                                                        <template x-if="!row.isValid"><span class="text-rose-700 font-semibold" x-text="row.errors[0]"></span></template>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                    <span class="text-[11px] text-slate-500">Hanya baris valid yang akan dikirim ke server. Identitas pengunggah diambil otomatis dari sesi.</span>
                                    <button @click="commit()" :disabled="isSubmitting || !isAllowed || validCount === 0" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                        <span x-text="isSubmitting ? 'Menyimpan ke Database...' : 'Simpan ' + validCount + ' Baris Valid'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>
                        </div>

                        <template x-if="submitResult">
                            <div class="p-4 rounded-2xl border text-xs font-medium flex flex-wrap items-center justify-between gap-3" :class="submitResult.success ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                                <span x-text="submitResult.message"></span>
                                <a x-show="submitResult.success && selectedDataset" :href="'/dataset/' + selectedDataset?.slug" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-[11px] transition shrink-0">
                                    <span>Lihat Tabel &amp; Grafik Publik</span>
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            @endif

            {{-- ================= TAB TOPICS ================= --}}
            @if ($currentTab === 'topics')
                <div class="space-y-6" x-data="adminTopics">
                    <div x-show="notice" x-cloak class="px-4 py-3 rounded-2xl text-xs border" :class="notice?.ok ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'" x-text="notice?.text"></div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
                        <div>
                            <div class="flex items-center gap-2"><div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><i data-lucide="folder-tree" class="w-4 h-4"></i></div><h3 class="text-base font-extrabold text-slate-900 tracking-tight">Taksonomi &amp; Topik Urusan Pemerintahan</h3></div>
                            <p class="text-xs text-slate-500 mt-1">Topik urusan dikalibrasi secara dinamis dengan indeks agregasi dataset aktif di portal Satu Data Kalbar.</p>
                        </div>
                        <button @click="showForm = true" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-xs cursor-pointer self-start sm:self-auto"><i data-lucide="plus" class="w-4 h-4"></i><span>Tambah Topik Urusan</span></button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <template x-for="t in topics" :key="t.id">
                            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 flex flex-col justify-between hover:border-emerald-500/50 hover:shadow-xs transition group">
                                <div>
                                    <div class="flex items-center justify-between mb-3.5">
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center border" :class="bgFor(t)"><i :data-lucide="iconFor(t)" class="w-5 h-5"></i></div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold border border-slate-200" x-text="t.slug"></span>
                                            <span class="text-xs font-extrabold text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200" x-text="(t.datasetCount ?? 0) + ' Dataset'"></span>
                                        </div>
                                    </div>
                                    <h4 class="font-extrabold text-slate-900 text-base group-hover:text-emerald-700 transition" x-text="t.name"></h4>
                                    <p class="text-xs text-slate-500 mt-1.5 leading-relaxed line-clamp-2" x-text="t.description || 'Indikator pembangunan sektoral Provinsi Kalimantan Barat'"></p>
                                </div>
                                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                                    <a :href="'/dataset?topic=' + t.slug" target="_blank" class="text-xs text-emerald-700 hover:text-emerald-800 font-bold flex items-center gap-1 group-hover:underline"><span>Lihat Dataset Terafiliasi</span><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-emerald-600"></i></a>
                                    <span class="text-[10px] text-slate-400 font-mono truncate max-w-[140px]" x-text="'ID: ' + t.id"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div x-show="showForm" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 animate-in" @click.self="showForm = false">
                        <form @submit.prevent="submit()" class="bg-white border border-slate-200/90 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><i data-lucide="folder-tree" class="w-4 h-4"></i></div>
                                    <div><h3 class="font-extrabold text-slate-900 text-sm">Tambah Topik Urusan Pemerintahan</h3><p class="text-[11px] text-slate-500">Kalibrasi taksonomi klasifikasi data sektoral</p></div>
                                </div>
                                <button type="button" @click="showForm = false" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition"><i data-lucide="x" class="w-4 h-4"></i></button>
                            </div>
                            <div class="space-y-3.5 text-xs">
                                <div>
                                    <label class="block text-slate-700 font-semibold mb-1">Nama Sektor / Topik Urusan:</label>
                                    <input type="text" required x-model="name" @input="suggestSlug()" placeholder="Contoh: Energi & Sumber Daya Mineral" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white font-medium transition">
                                </div>
                                <div>
                                    <label class="block text-slate-700 font-semibold mb-1">Slug URL Identifikasi (Unik):</label>
                                    <input type="text" required x-model="slug" placeholder="energi-sdm" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white font-mono transition">
                                </div>
                                <div>
                                    <label class="block text-slate-700 font-semibold mb-1">Deskripsi Singkat:</label>
                                    <textarea rows="2" x-model="description" placeholder="Indikator bauran energi baru terbarukan, ketenagalistrikan, dan konservasi sumber daya alam..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-slate-900 outline-none focus:border-emerald-600 focus:bg-white resize-none font-medium transition"></textarea>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button type="button" @click="showForm = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">Batal</button>
                                <button type="submit" :disabled="saving" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs disabled:opacity-50" x-text="saving ? 'Menyimpan...' : 'Simpan Topik'"></button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- ================= TAB LOGS ================= --}}
            @if ($currentTab === 'logs')
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
                        <div>
                            <div class="flex items-center gap-2"><div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-100"><i data-lucide="clipboard-list" class="w-4 h-4"></i></div><h3 class="text-base font-extrabold text-slate-900 tracking-tight">Jejak Audit &amp; Riwayat Ingestion (Audit Trail)</h3></div>
                            <p class="text-xs text-slate-500 mt-1">Merekam seluruh rekam jejak pemutakhiran deret waktu dengan atribusi identitas NIP petugas produsen data resmi.</p>
                        </div>
                        <span class="text-xs font-mono font-bold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200 self-start sm:self-auto">Total Log: {{ count($importLogs) }}</span>
                    </div>
                    <div class="bg-white border border-slate-200/90 rounded-3xl overflow-hidden shadow-xs">
                        <div class="sm:hidden flex items-center justify-between text-[11px] text-slate-500 px-4 py-2 bg-slate-50 border-b border-slate-200">
                            <span>Geser tabel ke samping untuk melihat aksi manajemen</span>
                            <span class="font-semibold text-emerald-700">→</span>
                        </div>
                        <div class="overflow-x-auto thin-scroll">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50/90 text-slate-600 text-[10px] uppercase font-mono tracking-wider border-b border-slate-200">
                                    <tr><th class="py-3 px-4">Waktu &amp; Berkas</th><th class="py-3 px-4">Dataset Sasaran</th><th class="py-3 px-4">Petugas Pengunggah (NIP / Instansi)</th><th class="py-3 px-4 text-center">Jumlah Baris</th><th class="py-3 px-4 text-center">Status Verifikasi</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($importLogs as $log)
                                        <tr class="hover:bg-slate-50/80 transition">
                                            <td class="py-3.5 px-4 font-mono">
                                                <div class="font-bold text-slate-900 text-xs flex items-center gap-1.5"><i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i><span class="truncate max-w-[200px]">{{ $log['filename'] }}</span></div>
                                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $log['uploaded_at'] ? \Carbon\Carbon::parse($log['uploaded_at'])->translatedFormat('j M Y, H:i') : '-' }}</div>
                                            </td>
                                            <td class="py-3.5 px-4 font-semibold text-slate-900 max-w-[240px]"><span class="line-clamp-1">{{ $log['dataset_title'] ?? '-' }}</span></td>
                                            <td class="py-3.5 px-4 text-slate-600 text-xs max-w-[280px]"><div class="font-medium text-slate-900 line-clamp-1">{{ $log['uploaded_by'] ?? '-' }}</div></td>
                                            <td class="py-3.5 px-4 text-center font-mono font-extrabold text-emerald-700">{{ $log['inserted_rows'] }}</td>
                                            <td class="py-3.5 px-4 text-center">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ ($log['verification_status'] ?? '') === 'verified' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                                    <i data-lucide="badge-check" class="w-3.5 h-3.5 text-emerald-600"></i><span>{{ ($log['verification_status'] ?? '') === 'verified' ? 'Terverifikasi' : 'Menunggu Review' }}</span>
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada log ingestion.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </main>
    </div>
</div>
@endsection

@push('scripts')
@if ($currentTab === 'datasets')
@php
    $defaultPres = [
        'layout' => 'region_by_year',
        'default_tab' => 'table',
        'province_position' => 'bottom',
        'row_sort' => 'bps_code',
        'decimals' => 2,
        'footnote' => '',
        'show_chart' => true,
        'show_map' => true,
        'show_ranking' => true,
        'show_compare' => true,
        'show_narrative' => true,
    ];
    $compactAdminDatasets = array_map(function ($d) use ($defaultPres) {
        $presDiff = [];
        foreach (($d['presentation'] ?? []) as $k => $v) {
            if (! array_key_exists($k, $defaultPres) || $defaultPres[$k] !== $v) {
                $presDiff[$k] = $v;
            }
        }
        $row = [
            'id' => $d['id'],
            'slug' => $d['slug'],
            'title' => $d['title'],
            'description' => $d['description'],
            'unit' => $d['unit'],
            'frequency' => $d['frequency'],
            'polarity' => $d['polarity'],
            'is_featured' => $d['is_featured'],
            'records_count' => $d['records_count'],
            'org_id' => $d['organization']['id'] ?? '',
            'topic_id' => $d['topic']['id'] ?? '',
        ];
        if (count($presDiff) > 0) {
            $row['presentation'] = $presDiff;
        }
        return $row;
    }, $adminDatasets);
@endphp
<script>
window.__ADMIN_DATASETS__ = {!! js_json([
    'datasets' => $compactAdminDatasets,
    'topics' => array_map(fn ($t) => ['id' => (string) $t['id'], 'name' => $t['name'], 'slug' => $t['slug']], $topics),
    'organizations' => array_map(fn ($o) => ['id' => (string) $o['id'], 'name' => $o['name'], 'slug' => $o['slug']], $organizations),
    'officer' => $officer,
]) !!};
</script>
@endif
@if ($currentTab === 'ingestion')
<script>
window.__ADMIN_INGESTION__ = {!! js_json([
    'datasets' => array_map(fn ($d) => [
        'id' => $d['id'], 'slug' => $d['slug'], 'title' => $d['title'], 'unit' => $d['unit'], 'frequency' => $d['frequency'],
        'organization' => $d['organization'], 'topic' => $d['topic'], 'categories' => $d['categories'],
    ], $adminDatasets),
    'regions' => array_map(fn ($r) => ['code' => $r['code'], 'name' => $r['name']], $regions),
    'officer' => $officer,
    'preselect' => (string) request()->query('dataset', ''),
]) !!};
</script>
@endif
@if ($currentTab === 'topics')
<script>
window.__ADMIN_TOPICS__ = {!! js_json(['topics' => $topics]) !!};
</script>
@endif
@endpush
