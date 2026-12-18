@extends('layouts.app')

@section('title', 'Dokumentasi API Publik - '.portal('name'))
@section('meta_description', 'Dokumentasi REST API v1 dan interoperabilitas CKAN v3 Portal Satu Data Kalimantan Barat. Akses terbuka tanpa API key dalam format JSON, CSV, Excel, dan GeoJSON.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="{
    sampleSlug: '{{ $sampleSlug }}',
    activeUrl: '/api/v1/datasets/{{ $sampleSlug }}',
    loading: false,
    status: null,
    elapsedMs: null,
    responseText: '',
    copied: '',
    async tryEndpoint(url) {
        this.activeUrl = url;
        this.loading = true;
        this.status = null;
        const t0 = performance.now();
        try {
            const res = await fetch(url);
            this.status = res.status;
            this.elapsedMs = Math.round(performance.now() - t0);
            const ct = res.headers.get('content-type') || '';
            const raw = await res.text();
            if (ct.includes('json')) {
                try {
                    const parsed = JSON.parse(raw);
                    this.responseText = JSON.stringify(parsed, null, 2).slice(0, 6000);
                } catch { this.responseText = raw.slice(0, 6000); }
            } else {
                this.responseText = raw.slice(0, 4000);
            }
        } catch (e) {
            this.status = 'ERR';
            this.responseText = 'Gagal memanggil endpoint: ' + e.message;
        } finally {
            this.loading = false;
        }
    },
    async copyCode(text, key) {
        try { await navigator.clipboard.writeText(text); } catch {}
        this.copied = key;
        setTimeout(() => { if (this.copied === key) this.copied = ''; }, 1800);
    }
}">
    <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
        <a href="/" class="hover:text-emerald-700">Beranda</a>
        <span class="mx-1">/</span>
        <span class="font-semibold text-slate-700">Dokumentasi API Publik</span>
    </nav>

    <header class="mb-8">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-bold mb-3 border border-blue-200">
            <i data-lucide="code-2" class="w-3.5 h-3.5"></i>
            <span>RESTful API v1 &amp; CKAN v3 Facade &bull; Tanpa API Key</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">Dokumentasi API Satu Data Kalbar</h1>
        <p class="text-sm text-slate-600 mt-1.5 max-w-3xl leading-relaxed">Akses langsung {{ number_format($totalDatasets, 0, ',', '.') }} dataset terverifikasi, metadata SDI, peta GeoJSON 14 kabupaten/kota, dan jadwal rilis untuk aplikasi pemerintah, riset Python/R, maupun integrasi Satu Data Indonesia (CKAN).</p>
    </header>

    {{-- Live Try-It Console --}}
    <section class="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-md mb-8 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <i data-lucide="terminal" class="w-4 h-4 text-emerald-400"></i>
                    <span>Uji Coba Endpoint Langsung</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Klik salah satu endpoint di bawah atau ketik path API untuk melihat respon langsung dari server.</p>
            </div>
            <div x-show="status !== null" x-cloak class="flex items-center gap-2 text-xs font-mono">
                <span class="px-2 py-0.5 rounded font-bold" :class="status >= 200 && status < 300 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/20 text-rose-300 border border-rose-500/40'" x-text="'HTTP ' + status"></span>
                <span class="text-slate-400" x-text="elapsedMs + ' ms'"></span>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" x-model="activeUrl" class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-emerald-300 font-mono text-xs outline-none focus:border-emerald-500">
            <button type="button" @click="tryEndpoint(activeUrl)" :disabled="loading" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-bold transition cursor-pointer shrink-0">
                <span x-text="loading ? 'Memanggil...' : 'Jalankan GET'"></span>
            </button>
        </div>
        <div x-show="responseText" x-cloak>
            <pre class="p-4 rounded-2xl bg-slate-950 border border-slate-800 text-[11px] font-mono text-slate-200 max-h-80 overflow-auto leading-relaxed" x-text="responseText"></pre>
        </div>
    </section>

    {{-- Endpoints Catalog --}}
    @php
        $groups = [
            [
                'title' => 'Dataset & Ekspor Data',
                'badge' => 'REST API v1',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/api/v1/datasets', 'try' => '/api/v1/datasets', 'desc' => 'Daftar seluruh dataset publik. Mendukung parameter ?q=, ?topic=, dan ?frequency=.'],
                    ['method' => 'GET', 'path' => '/api/v1/datasets/{slug}', 'try' => '/api/v1/datasets/'.$sampleSlug, 'desc' => 'Detail lengkap satu dataset beserta metadata SDI, insight, dan seluruh records deret waktu.'],
                    ['method' => 'GET', 'path' => '/api/v1/datasets/{slug}/export?format={csv|xlsx|xlsx-matrix|json|geojson}', 'try' => '/api/v1/datasets/'.$sampleSlug.'/export?format=json', 'desc' => 'Unduh data dalam format CSV Tidy, Excel Tidy, Excel Matriks gaya BPS, JSON, atau GeoJSON (tambahkan &year=YYYY untuk GeoJSON).'],
                    ['method' => 'GET', 'path' => '/api/v1/datasets/featured', 'try' => '/api/v1/datasets/featured', 'desc' => 'Daftar dataset unggulan yang tampil di beranda portal.'],
                ],
            ],
            [
                'title' => 'Katalog, Referensi Wilayah & Spasial',
                'badge' => 'REST API v1',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/api/v1/search?q={keyword}&limit={n}', 'try' => '/api/v1/search?q=ikan&limit=5', 'desc' => 'Pencarian cepat dataset berdasarkan judul, deskripsi, topik, atau OPD.'],
                    ['method' => 'GET', 'path' => '/api/v1/topics', 'try' => '/api/v1/topics', 'desc' => 'Daftar topik urusan pembangunan beserta jumlah dataset.'],
                    ['method' => 'GET', 'path' => '/api/v1/organizations', 'try' => '/api/v1/organizations', 'desc' => 'Daftar OPD produsen data resmi di Kalimantan Barat.'],
                    ['method' => 'GET', 'path' => '/api/v1/regions', 'try' => '/api/v1/regions', 'desc' => 'Kode wilayah standar BPS untuk Provinsi dan 14 Kabupaten/Kota.'],
                    ['method' => 'GET', 'path' => '/api/v1/regions/geojson', 'try' => '/api/v1/regions/geojson', 'desc' => 'Peta dasar GeoJSON batas administrasi 14 Kabupaten/Kota Kalimantan Barat.'],
                ],
            ],
            [
                'title' => 'Jadwal Rilis & Interoperabilitas CKAN v3 (SDI Pusat)',
                'badge' => 'ARC & CKAN v3',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/api/v1/release-calendar', 'try' => '/api/v1/release-calendar?page=1&pageSize=5', 'desc' => 'Kalender rilis data (Advance Release Calendar) dengan filter ?month=, ?producer=, ?periodicity=, ?search=.'],
                    ['method' => 'GET', 'path' => '/api/3/action/package_search', 'try' => '/api/3/action/package_search?rows=5', 'desc' => 'Endpoint kompatibel CKAN v3 Action API untuk harvesting portal Satu Data Indonesia Pusat.'],
                    ['method' => 'GET', 'path' => '/api/3/action/package_show?id={slug}', 'try' => '/api/3/action/package_show?id='.$sampleSlug, 'desc' => 'Detail paket dataset dalam skema CKAN v3 lengkap dengan tautan resources CSV/Excel/GeoJSON.'],
                ],
            ],
        ];
    @endphp

    <div class="space-y-6 mb-10">
        @foreach ($groups as $group)
            <section class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">{{ $group['title'] }}</h2>
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">{{ $group['badge'] }}</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($group['endpoints'] as $ep)
                        <div class="py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-[10px] font-extrabold">{{ $ep['method'] }}</span>
                                    <code class="text-xs font-mono font-bold text-slate-900 break-all">{{ $ep['path'] }}</code>
                                </div>
                                <p class="text-xs text-slate-600">{{ $ep['desc'] }}</p>
                            </div>
                            <button type="button" @click="tryEndpoint('{{ $ep['try'] }}'); window.scrollTo({ top: 180, behavior: 'smooth' })" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-emerald-600 text-slate-700 hover:text-white text-xs font-bold transition cursor-pointer shrink-0 self-start md:self-auto">
                                Coba Endpoint
                            </button>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Quickstart Snippets --}}
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 shadow-xs space-y-4">
        <h2 class="text-base font-bold text-slate-900">Contoh Integrasi Cepat (Python &amp; R)</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="rounded-2xl bg-slate-900 p-4 space-y-2">
                <div class="flex items-center justify-between text-slate-300 font-bold">
                    <span>Python (pandas)</span>
                    <button type="button" @click="copyCode(`import pandas as pd\nurl = '${window.location.origin}/api/v1/datasets/{{ $sampleSlug }}/export?format=csv'\ndf = pd.read_csv(url)\nprint(df.head())`, 'py')" class="text-[10px] px-2 py-0.5 rounded bg-slate-800 hover:bg-emerald-600 text-white cursor-pointer" x-text="copied === 'py' ? 'Tersalin!' : 'Salin'"></button>
                </div>
                <pre class="font-mono text-[11px] text-emerald-300 overflow-x-auto leading-relaxed">import pandas as pd
url = "{{ url('/api/v1/datasets/'.$sampleSlug.'/export?format=csv') }}"
df = pd.read_csv(url)
print(df.head())</pre>
            </div>
            <div class="rounded-2xl bg-slate-900 p-4 space-y-2">
                <div class="flex items-center justify-between text-slate-300 font-bold">
                    <span>R (tidyverse / base)</span>
                    <button type="button" @click="copyCode(`url <- '${window.location.origin}/api/v1/datasets/{{ $sampleSlug }}/export?format=csv'\ndf <- read.csv(url)\nhead(df)`, 'r')" class="text-[10px] px-2 py-0.5 rounded bg-slate-800 hover:bg-emerald-600 text-white cursor-pointer" x-text="copied === 'r' ? 'Tersalin!' : 'Salin'"></button>
                </div>
                <pre class="font-mono text-[11px] text-sky-300 overflow-x-auto leading-relaxed">url &lt;- "{{ url('/api/v1/datasets/'.$sampleSlug.'/export?format=csv') }}"
df &lt;- read.csv(url)
head(df)</pre>
            </div>
        </div>
    </section>
</div>
@endsection
