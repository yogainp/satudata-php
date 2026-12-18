@extends('layouts.app')

@section('title', 'Profil Wilayah 14 Kabupaten/Kota - '.portal('name'))
@section('meta_description', 'Profil data terpadu 14 kabupaten dan kota di Provinsi Kalimantan Barat: ringkasan indikator pembangunan lintas sektor siap unduh.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
        <a href="/" class="hover:text-emerald-700">Beranda</a>
        <span class="mx-1">/</span>
        <span class="font-semibold text-slate-700">Profil Wilayah</span>
    </nav>

    <header class="mb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-3 border border-emerald-200">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                <span>Dashboard Terpadu 14 Kabupaten/Kota</span>
            </div>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Profil Wilayah Kalimantan Barat</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl leading-relaxed">Pilih salah satu kabupaten atau kota untuk melihat rangkuman seluruh indikator pembangunan lintas sektor, perbandingan terhadap rata-rata Provinsi Kalimantan Barat, serta ekspor profil dalam satu berkas.</p>
        </div>
        <a href="/analisis/eksplorasi" class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-slate-900 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs self-start lg:self-auto shrink-0">
            <i data-lucide="scatter-chart" class="w-4 h-4"></i>
            <span>Eksplorasi Lintas-Indikator</span>
        </a>
    </header>

    {{-- Interactive Map Picker --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs mb-8" x-data="{ hovered: null }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 mb-4 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Peta Interaktif 14 Kabupaten/Kota</h2>
                <p class="text-xs text-slate-500">Klik wilayah pada peta untuk langsung membuka profil lengkap daerah tersebut.</p>
            </div>
            <span class="text-xs font-semibold text-emerald-700" x-show="hovered" x-cloak x-text="'Klik untuk buka: ' + hovered"></span>
        </div>
        <div class="relative w-full aspect-[16/9] max-h-[420px] bg-slate-50/70 rounded-2xl border border-slate-100 flex items-center justify-center p-2">
            <svg viewBox="20 15 640 590" class="w-full h-full max-h-[400px]" preserveAspectRatio="xMidYMid meet">
                @foreach ($svgPaths as $r)
                    <a href="/wilayah/{{ $r['code'] }}" aria-label="Buka profil {{ $r['name'] }}">
                        <g class="cursor-pointer group" @mouseenter="hovered = '{{ $r['name'] }}'" @mouseleave="hovered = null">
                            <path d="{{ $r['d'] }}" fill="#10b981" fill-opacity="0.22" stroke="#047857" stroke-width="1.3" stroke-linejoin="round" class="transition-all duration-150 hover:fill-emerald-600 hover:fill-opacity-60"></path>
                            <text x="{{ $r['labelX'] }}" y="{{ $r['labelY'] }}" text-anchor="middle" class="text-[10px] font-bold fill-slate-800 pointer-events-none select-none">{{ str_replace(['Kab. ', 'Kota '], '', $r['name']) }}</text>
                        </g>
                    </a>
                @endforeach
            </svg>
        </div>
    </section>

    {{-- Region Cards Grid --}}
    <section>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-900">Daftar Kabupaten &amp; Kota ({{ count($regions) }} Wilayah)</h2>
            <span class="text-xs text-slate-500">Kode Wilayah Standar BPS</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($regions as $reg)
                <a href="/wilayah/{{ $reg['code'] }}" class="group bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md hover:border-emerald-500 transition flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">{{ $reg['code'] }}</span>
                            <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded {{ $reg['type'] === 'kota' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">{{ $reg['type'] }}</span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-emerald-700 transition truncate">{{ $reg['name'] }}</h3>
                        <p class="text-xs text-slate-500 mt-1">
                            <strong class="text-slate-700 tabular-nums">{{ $reg['indicator_count'] }}</strong> indikator tersedia
                        </p>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-slate-50 group-hover:bg-emerald-600 text-slate-400 group-hover:text-white flex items-center justify-center transition shrink-0">
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection
