@extends('layouts.app')

@section('title', '404 Halaman Tidak Ditemukan - '.portal('name'))

@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
    <div class="text-center">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold tracking-wide uppercase border border-emerald-200">
            <i data-lucide="compass" class="h-3.5 w-3.5" aria-hidden="true"></i>
            Halaman tidak ditemukan
        </span>
        <p class="mt-6 text-7xl sm:text-8xl font-extrabold tracking-tight text-slate-900" aria-hidden="true">
            404
        </p>
        <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold text-slate-900">
            Data yang Anda cari tidak tersedia
        </h1>
        <p class="mt-3 text-sm sm:text-base text-slate-600 max-w-xl mx-auto leading-relaxed">
            Alamat halaman mungkin salah, atau dataset sudah dipindahkan. Anda bisa mencari indikator di katalog atau kembali ke beranda.
        </p>
        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="/dataset" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-sm font-bold transition shadow-xs">
                <i data-lucide="search" class="h-4 w-4" aria-hidden="true"></i>
                Cari di Katalog
            </a>
            <a href="/" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition">
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                Kembali ke Beranda
            </a>
        </div>
    </div>
</section>
@endsection
