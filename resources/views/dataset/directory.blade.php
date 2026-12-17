@extends('layouts.app')

@section('title', $dataset['title'].' - '.portal('name'))
@section('meta_description', $dataset['description'])

@section('content')
<div class="min-h-screen bg-slate-50/70 text-slate-900 pb-20" x-data="directoryCatalog">
    <div class="bg-white border-b border-slate-200/80 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="/dataset" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/80 transition-colors border border-slate-200/70">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Kembali ke Katalog</span>
                </a>
                <div class="hidden sm:flex items-center gap-2 text-xs text-slate-400">
                    <span>/</span><span class="text-slate-500 font-medium truncate max-w-xs">{{ $dataset['topic']['name'] }}</span>
                    <span>/</span><span class="text-emerald-700 font-medium">Direktori &amp; Katalog</span>
                </div>
            </div>
            <button @click="exportCSV('{{ $dataset['slug'] }}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-xs transition-colors">
                <i data-lucide="download" class="w-3.5 h-3.5"></i><span>Unduh CSV</span>
            </button>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80"><i data-lucide="building-2" class="w-3.5 h-3.5"></i>Direktori &amp; Katalog Entitas</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200"><i data-lucide="layers" class="w-3.5 h-3.5 text-slate-500"></i>{{ $dataset['topic']['name'] }}</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200"><i data-lucide="shield-check" class="w-3.5 h-3.5 text-blue-600"></i>Data Induk SDI Terverifikasi</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">{{ $dataset['title'] }}</h1>
            <p class="text-slate-600 text-sm sm:text-base leading-relaxed max-w-4xl mb-6">{{ $dataset['description'] }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-slate-100">
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Total Entitas</p>
                    <p class="text-2xl font-bold text-slate-900"><span x-text="items.length">0</span> <span class="text-xs font-normal text-slate-500">Unit</span></p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Produsen Data</p>
                    <p class="text-sm font-bold text-slate-900 truncate" title="{{ $dataset['organization']['name'] }}">{{ $dataset['organization']['name'] }}</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Kategori Sektor</p>
                    <p class="text-sm font-bold text-slate-900"><span x-text="categories.length">0</span> Kategori</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Status Data</p>
                    <p class="text-sm font-bold text-emerald-600">Terbuka &amp; Publik</p>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-6">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs flex flex-col md:flex-row gap-4 items-center justify-between">
            <div class="relative w-full md:w-96">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="search" placeholder="Cari nama entitas, alamat, atau kategori..." class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all text-slate-800">
            </div>
            <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-between md:justify-end">
                <select x-model="category" class="p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg font-semibold text-slate-700 outline-none focus:border-emerald-600">
                    <option value="all">Semua Kategori</option>
                    <template x-for="c in categories" :key="c"><option :value="c" x-text="c"></option></template>
                </select>
                <div class="flex items-center bg-slate-100 p-1 rounded-lg">
                    <button @click="viewMode = 'grid'" :class="viewMode === 'grid' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600'" class="p-1.5 rounded-md transition"><i data-lucide="grid" class="w-4 h-4"></i></button>
                    <button @click="viewMode = 'table'" :class="viewMode === 'table' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600'" class="p-1.5 rounded-md transition"><i data-lucide="list" class="w-4 h-4"></i></button>
                </div>
                <span class="text-xs text-slate-500 font-medium tabular-nums"><span x-text="filtered.length"></span> entitas</span>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <template x-if="filtered.length === 0">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs space-y-2">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto"><i data-lucide="building-2" class="w-7 h-7"></i></div>
                <h3 class="text-base font-bold text-slate-800">Belum ada entitas direktori yang tercatat</h3>
                <p class="text-xs text-slate-500 max-w-lg mx-auto">Dataset ini belum memiliki baris direktori pada database. Entitas OPD dapat ditambahkan melalui tabel <span class="font-mono">directory_items</span>.</p>
            </div>
        </template>

        <template x-if="filtered.length > 0 && viewMode === 'grid'">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="item in filtered" :key="item.id">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-md transition space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span x-show="item.category" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200" x-text="item.category"></span>
                                <h3 class="font-bold text-slate-900 text-sm mt-1.5" x-text="item.name"></h3>
                            </div>
                            <span class="text-[10px] font-mono text-slate-400" x-text="item.code"></span>
                        </div>
                        <div class="space-y-1.5 text-xs text-slate-600">
                            <div x-show="item.address" class="flex items-start gap-2"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400 mt-0.5 shrink-0"></i><span x-text="item.address"></span></div>
                            <div x-show="item.phone" class="flex items-center gap-2"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i><span x-text="item.phone"></span></div>
                            <div x-show="item.email" class="flex items-center gap-2"><i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i><span x-text="item.email"></span></div>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="filtered.length > 0 && viewMode === 'table'">
            <div class="bg-white rounded-2xl border border-slate-200/80 overflow-x-auto shadow-xs">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100/80 text-slate-700 uppercase font-bold text-[11px]">
                        <tr><th class="p-3">Kode</th><th class="p-3">Nama Entitas</th><th class="p-3">Kategori</th><th class="p-3">Alamat</th><th class="p-3">Telepon</th><th class="p-3">Email</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="item in filtered" :key="item.id">
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-mono text-slate-500" x-text="item.code"></td>
                                <td class="p-3 font-bold text-slate-900" x-text="item.name"></td>
                                <td class="p-3" x-text="item.category"></td>
                                <td class="p-3" x-text="item.address"></td>
                                <td class="p-3" x-text="item.phone"></td>
                                <td class="p-3" x-text="item.email"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__DIRECTORY__ = {!! js_json(['items' => $dataset['directoryItems'] ?? []]) !!};
</script>
@endpush
