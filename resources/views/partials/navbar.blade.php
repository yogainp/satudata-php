<div x-data="navbar" class="contents">
    {{-- TOP OFFICIAL SERVICE BANNER --}}
    <div class="bg-slate-900 text-white text-xs px-3 sm:px-4 py-2 border-b border-slate-800 sticky top-0 z-50 shadow-xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="bg-emerald-500/20 text-emerald-300 font-semibold px-2 py-0.5 rounded text-[10px] uppercase tracking-wider border border-emerald-500/30 shrink-0">
                    Layanan Resmi
                </span>
                <span class="text-slate-300 font-medium hidden sm:inline text-[11px] truncate">
                    Portal Terpadu Satu Data Indonesia &bull; Pemerintah Provinsi Kalimantan Barat
                </span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] text-slate-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Data Terbuka Aktif</span>
                </span>
                <a href="/dataset" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-600 font-semibold text-white rounded text-[11px] transition shadow-xs whitespace-nowrap">
                    Jelajah Data
                </a>
                <a href="/api-docs" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-medium rounded text-[11px] transition border border-slate-700 flex items-center gap-1 whitespace-nowrap" title="Dokumentasi API Terbuka &amp; Integrasi CKAN">
                    <i data-lucide="code-2" class="w-3 h-3 text-emerald-400 shrink-0"></i>
                    <span class="hidden sm:inline">API Terbuka</span>
                    <span class="sm:hidden">API</span>
                </a>
            </div>
        </div>
    </div>

    {{-- MAIN NAVIGATION --}}
    <nav class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-8 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2">
            <a href="/" class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
                <div class="h-10 sm:h-11 w-9 sm:w-10 flex items-center justify-center shrink-0">
                    <img src="/logo-kalbar.svg" alt="Lambang Provinsi Kalimantan Barat" width="40" height="44" class="h-10 sm:h-11 w-auto max-w-full object-contain group-hover:scale-105 transition">
                </div>
                <div class="min-w-0">
                    <div class="font-extrabold text-slate-900 text-base sm:text-lg leading-tight tracking-tight truncate">{{ strtoupper(portal('name')) }}</div>
                    <div class="text-[9px] sm:text-[10px] text-emerald-700 font-semibold tracking-wide uppercase truncate">{{ portal('footerCopyright') }}</div>
                </div>
            </a>

            @php
                $navLinks = [
                    ['href' => '/', 'label' => 'Beranda'],
                    ['href' => '/dataset', 'label' => 'Katalog Dataset'],
                    ['href' => '/wilayah', 'label' => 'Profil Wilayah'],
                    ['href' => '/analisis', 'label' => 'Analisis'],
                    ['href' => '/jadwal-rilis', 'label' => 'Jadwal Rilis'],
                    ['href' => '/api-docs', 'label' => 'API'],
                ];
                $currentPath = '/'.ltrim(request()->path(), '/');
            @endphp
            <div class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                @foreach ($navLinks as $link)
                    @php $isActive = $link['href'] === '/' ? $currentPath === '/' : str_starts_with($currentPath, $link['href']); @endphp
                    <a href="{{ $link['href'] }}" class="transition {{ $isActive ? 'text-emerald-700 font-bold border-b-2 border-emerald-600 pb-1' : 'hover:text-emerald-600' }}">{{ $link['label'] }}</a>
                @endforeach
            </div>

            <div class="flex items-center gap-3">
                <button @click="handleGlobalSpeech()" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition shadow-xs cursor-pointer" title="Dengarkan ringkasan suara halaman ini">
                    <template x-if="isSpeaking">
                        <span class="inline-flex items-center gap-2">
                            <i data-lucide="volume-x" class="w-4 h-4 text-rose-600 animate-pulse"></i>
                            <span class="text-rose-600">Hentikan Suara</span>
                        </span>
                    </template>
                    <template x-if="!isSpeaking">
                        <span class="inline-flex items-center gap-2">
                            <i data-lucide="volume-2" class="w-4 h-4 text-emerald-600"></i>
                            <span class="hidden sm:inline">Dengarkan Halaman</span>
                        </span>
                    </template>
                </button>
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 text-slate-600 hover:text-slate-900" aria-label="Menu">
                    <i data-lucide="menu" class="w-6 h-6" x-show="!mobileMenuOpen"></i>
                    <i data-lucide="x" class="w-6 h-6" x-show="mobileMenuOpen" x-cloak></i>
                </button>
            </div>
        </div>

        <div x-show="mobileMenuOpen" x-cloak class="md:hidden border-t border-slate-100 bg-white px-4 py-4 space-y-3">
            @foreach ($navLinks as $link)
                <a href="{{ $link['href'] }}" @click="mobileMenuOpen = false" class="block text-sm font-semibold text-slate-700 hover:text-emerald-600 py-1">{{ $link['label'] }}</a>
            @endforeach
        </div>
    </nav>
</div>
