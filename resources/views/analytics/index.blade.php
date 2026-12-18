@extends('layouts.app')

@section('title', 'Analisis & Visualisasi - Satu Data Kalbar')
@section('meta_description', 'Analisis lintas-indikator Kalimantan Barat: tren, disparitas antar kabupaten/kota, dan konsentrasi produksi bersumber dari data resmi terverifikasi dengan standar kualitas tier A/B.')

@php
    $tierStyle = [
        'A' => ['label' => 'Tier A', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'B' => ['label' => 'Tier B', 'classes' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'C' => ['label' => 'Tier C', 'classes' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'D' => ['label' => 'Tier D', 'classes' => 'bg-rose-50 text-rose-800 border-rose-200'],
    ];
    $formatDate = function ($value) {
        if (! $value) return '-';
        try { return \Carbon\Carbon::parse($value)->translatedFormat('j F Y'); } catch (\Throwable) { return '-'; }
    };
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <header class="mb-8">
        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
            <a href="/" class="hover:text-emerald-700">Beranda</a>
            <span class="mx-1" aria-hidden>/</span>
            <span class="font-semibold text-slate-700">Analisis</span>
        </nav>
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs"><i data-lucide="bar-chart-3" class="w-6 h-6" aria-hidden></i></div>
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Analisis &amp; Visualisasi</h1>
                <p class="text-sm text-slate-600 mt-1 max-w-3xl">Cerita analisis lintas-indikator {{ portal('provinceName') }}. Seluruh angka dihitung dari basis data resmi terverifikasi (sumber BPS &amp; OPD) dan hanya menampilkan indikator kualitas tier A/B — tanpa imputasi, tanpa angka rekayasa.</p>
            </div>
        </div>
    </header>

    <section aria-label="Ringkasan kualitas indikator" class="mb-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach (['A', 'B', 'C', 'D'] as $tier)
                <div class="p-4 rounded-2xl border shadow-xs {{ $tierStyle[$tier]['classes'] }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider">{{ $tierStyle[$tier]['label'] }}</span>
                        <i data-lucide="shield-check" class="w-4 h-4 opacity-70" aria-hidden></i>
                    </div>
                    <div class="text-2xl font-extrabold tabular-nums mt-1">{{ $summary['tierCounts'][$tier] }}</div>
                    <div class="text-[11px] opacity-80">
                        @if ($tier === 'A') siap dianalisis penuh
                        @elseif ($tier === 'B') dianalisis dengan catatan tahun data
                        @elseif ($tier === 'C') kartu angka, tanpa tren
                        @else tidak tampil sebagai angka resmi
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
            <i data-lucide="database" class="w-3 h-3" aria-hidden></i>
            Pemutakhiran indeks kualitas data per {{ $formatDate($summary['qualityComputedAt']) }}. Aturan penyajian: tier A penuh, tier B dengan keterangan &quot;data terakhir YYYY&quot;, tier C tanpa grafik tren, tier D belum ditampilkan.
        </p>
    </section>

    <section aria-label="Eksplorasi kustom lintas-indikator" class="mb-8">
        <div class="rounded-3xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white p-6 sm:p-8 border border-emerald-900/60 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[11px] font-bold">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    <span>Eksplorasi Kustom (Untuk Bappeda &amp; Peneliti)</span>
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold tracking-tight">Bandingkan 2 Indikator Secara Bebas (Scatter Plot &amp; Tren Ganda)</h2>
                <p class="text-xs sm:text-sm text-emerald-100/80 max-w-2xl">Pilih dua indikator dari sektor berbeda untuk melihat pola korelasi antar 14 kabupaten/kota lengkap dengan koefisien Pearson (r) dan perbandingan tren provinsi.</p>
            </div>
            <a href="/analisis/eksplorasi" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold rounded-xl text-xs transition shadow-xs shrink-0 self-start lg:self-auto">
                <span>Buka Eksplorasi Kustom</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>
    </section>

    <section aria-label="Daftar cerita analisis">
        <div class="flex items-center gap-2 mb-4">
            <i data-lucide="layers" class="w-4 h-4 text-emerald-700" aria-hidden></i>
            <h2 class="text-lg font-bold text-slate-900">Cerita Analisis</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($summary['stories'] as $story)
                @php $ready = $story['eligibleCount'] > 0; @endphp
                <a href="{{ $story['href'] }}" class="group block rounded-3xl border p-6 shadow-xs transition {{ $ready ? 'bg-white border-slate-200/90 hover:border-emerald-500 hover:shadow-md' : 'bg-slate-50 border-slate-200 hover:border-slate-300' }}">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <h3 class="font-bold text-slate-900 text-base group-hover:text-emerald-800 transition">{{ $story['title'] }}</h3>
                        <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400 group-hover:text-emerald-600 shrink-0 mt-1" aria-hidden></i>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed mb-4">{{ $story['description'] }}</p>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        @if ($story['tierCounts']['A'] > 0)
                            <span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 px-2 py-0.5 font-bold">{{ $story['tierCounts']['A'] }}× Tier A</span>
                        @endif
                        @if ($story['tierCounts']['B'] > 0)
                            <span class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 text-amber-800 px-2 py-0.5 font-bold">{{ $story['tierCounts']['B'] }}× Tier B</span>
                        @endif
                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 font-semibold {{ $ready ? 'border-slate-200 bg-white text-slate-700' : 'border-slate-200 bg-slate-100 text-slate-500' }}">
                            @if ($ready)
                                {{ $story['eligibleCount'] }}/{{ $story['declaredCount'] ?: '≥1' }} indikator memenuhi standar
                            @else
                                menunggu indikator memenuhi standar kualitas
                            @endif
                        </span>
                        @if ($story['runtimeSelection'])
                            <span class="inline-flex items-center rounded-md border border-slate-200 bg-white text-slate-500 px-2 py-0.5">pembaruan otomatis</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <footer class="mt-10 text-xs text-slate-500 border-t border-slate-100 pt-6">
        <p>Sumber angka: BPS Provinsi Kalimantan Barat &amp; OPD produsen data resmi (deret waktu tahunan terverifikasi). Katalog lengkap dengan lencana kualitas per dataset tersedia di <a href="/dataset" class="text-emerald-700 font-semibold hover:text-emerald-600">Katalog Dataset</a>.</p>
    </footer>
</div>
@endsection
