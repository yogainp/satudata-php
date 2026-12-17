@extends('layouts.admin')

@section('title', 'Masuk Konsol Administrator - Satu Data Kalimantan Barat')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-800 flex flex-col justify-between font-sans" x-data="{ showPassword: false }">
    <div class="bg-slate-900 text-white text-xs px-4 py-2 border-b border-slate-800">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="bg-emerald-500/20 text-emerald-300 font-bold px-2 py-0.5 rounded text-[10px] uppercase tracking-wider border border-emerald-500/30 shrink-0">Gerbang Otentikasi</span>
                <span class="text-slate-300 font-medium hidden sm:inline text-[11px] truncate">Konsol Pengelola Terpadu Satu Data Indonesia &bull; Pemerintah Provinsi Kalimantan Barat</span>
            </div>
            <a href="/" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-lg text-[11px] font-medium transition border border-slate-700">
                <span>Kembali ke Portal Publik</span>
                <i data-lucide="external-link" class="w-3 h-3 text-slate-400"></i>
            </a>
        </div>
    </div>

    <main class="max-w-5xl mx-auto px-4 py-8 sm:py-12 w-full flex-1 flex items-center justify-center">
        <div class="w-full grid grid-cols-1 lg:grid-cols-12 rounded-3xl overflow-hidden shadow-xl border border-slate-200/90 bg-white">
            <div class="lg:col-span-5 hero-pattern p-6 sm:p-8 text-white flex flex-col justify-between relative overflow-hidden">
                <div class="relative z-10 space-y-6">
                    <div class="flex items-center gap-3">
                        <div class="h-12 w-10 flex items-center justify-center shrink-0">
                            <img src="/logo-kalbar.svg" alt="Lambang Provinsi Kalimantan Barat" width="40" height="48" class="h-12 w-auto max-w-full object-contain">
                        </div>
                        <div>
                            <div class="font-extrabold text-base tracking-tight text-white leading-tight">SATU DATA KALBAR</div>
                            <div class="text-[10px] text-emerald-200 uppercase tracking-wider font-semibold">Konsol Administrator Resmi</div>
                        </div>
                    </div>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-snug">Tata Kelola Data Deret Waktu Terintegrasi</h1>
                        <p class="text-xs text-emerald-100 font-light mt-2 leading-relaxed">Gerbang masuk terpadu bagi Walidata, Koordinator Forum BAPPERIDA, Pembina Data BPS, serta Produsen Data OPD se-Kalimantan Barat.</p>
                    </div>
                    <div class="space-y-3 pt-2 text-xs">
                        <div class="flex items-start gap-2.5 text-emerald-100"><i data-lucide="badge-check" class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5"></i><span>Kepatuhan Prinsip Satu Data Indonesia (Perpres No. 39/2019)</span></div>
                        <div class="flex items-start gap-2.5 text-emerald-100"><i data-lucide="badge-check" class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5"></i><span>Dukungan Peran Ganda Koordinator BAPPERIDA &amp; Walidata Diskominfo</span></div>
                        <div class="flex items-start gap-2.5 text-emerald-100"><i data-lucide="badge-check" class="w-4 h-4 text-emerald-300 shrink-0 mt-0.5"></i><span>Validasi Kodifikasi Wilayah BPS 6100–6114 &amp; Tidy Data</span></div>
                    </div>
                </div>
                <div class="relative z-10 pt-6 mt-6 border-t border-emerald-600/50 text-[11px] text-emerald-200/80 leading-relaxed">
                    &copy; 2026 Diskominfo &amp; BAPPERIDA Prov. Kalbar. Akses diaudit dan dilindungi peraturan perundang-undangan.
                </div>
            </div>

            <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between space-y-6">
                <div>
                    <div class="mb-6">
                        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Masuk ke Konsol Pengelola</h2>
                        <p class="text-xs text-slate-500 mt-1">Masukkan NIP (Nomor Induk Pegawai) atau Email ASN resmi Anda.</p>
                    </div>

                    @if (session('error'))
                        <div class="mb-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5 animate-in">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="/admin/login" class="space-y-4">
                        @csrf
                        <input type="hidden" name="callbackUrl" value="{{ $callbackUrl }}">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="identifier">NIP atau Email ASN Resmi:</label>
                            <div class="relative">
                                <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                                <input id="identifier" name="identifier" type="text" required value="{{ old('identifier') }}" placeholder="Contoh: 19780812 200501 1 003 atau email@kalbarprov.go.id" class="w-full bg-slate-50 border border-slate-200/90 rounded-xl pl-10 pr-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-600 focus:bg-white focus:ring-1 focus:ring-emerald-500/20 font-medium transition">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="password">Kata Sandi:</label>
                            <div class="relative">
                                <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                                <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required placeholder="Masukkan kata sandi akun Anda" class="w-full bg-slate-50 border border-slate-200/90 rounded-xl pl-10 pr-10 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-600 focus:bg-white focus:ring-1 focus:ring-emerald-500/20 font-medium transition">
                                <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer" :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                    <i data-lucide="eye" class="w-4 h-4" x-show="!showPassword"></i>
                                    <i data-lucide="eye-off" class="w-4 h-4" x-show="showPassword" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                            <span>Masuk ke Konsol Pengelola</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </form>

                    <div class="mt-6 pt-4 border-t border-slate-100 text-[11px] text-slate-500 leading-relaxed">
                        Akun pengelola terdaftar pada tabel <span class="font-mono">officer_profiles</span>. Kata sandi diverifikasi dengan hash bcrypt. Hubungi Walidata Diskominfo bila memerlukan reset kata sandi.
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
