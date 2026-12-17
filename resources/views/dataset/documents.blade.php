@extends('layouts.app')

@section('title', $dataset['title'].' - '.portal('name'))
@section('meta_description', $dataset['description'])

@section('content')
<div class="min-h-screen bg-slate-50/70 text-slate-900 pb-20" x-data="documentCollection">
    <div class="bg-white border-b border-slate-200/80 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="/dataset" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/80 transition-colors border border-slate-200/70">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Kembali ke Katalog</span>
                </a>
                <div class="hidden sm:flex items-center gap-2 text-xs text-slate-400">
                    <span>/</span><span class="text-slate-500 font-medium truncate max-w-xs">{{ $dataset['topic']['name'] }}</span>
                    <span>/</span><span class="text-emerald-700 font-medium">Koleksi Dokumen &amp; Regulasi</span>
                </div>
            </div>
            <button @click="downloadAll()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold shadow-xs transition-colors">
                <i data-lucide="folder-archive" class="w-3.5 h-3.5 text-emerald-400"></i><span>Unduh Paket (<span x-text="resources.length"></span> Berkas)</span>
            </button>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/80"><i data-lucide="file-text" class="w-3.5 h-3.5"></i>Koleksi Dokumen &amp; Regulasi (PDF)</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200"><i data-lucide="layers" class="w-3.5 h-3.5 text-slate-500"></i>{{ $dataset['topic']['name'] }}</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200"><i data-lucide="shield-check" class="w-3.5 h-3.5 text-blue-600"></i>Baku Mutu Pelayanan KARS</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">{{ $dataset['title'] }}</h1>
            <p class="text-slate-600 text-sm sm:text-base leading-relaxed max-w-4xl mb-6">{{ $dataset['description'] }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-slate-100">
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Jumlah Dokumen</p>
                    <p class="text-2xl font-bold text-slate-900"><span x-text="resources.length">0</span> <span class="text-xs font-normal text-slate-500">Berkas PDF</span></p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Instansi Penerbit</p>
                    <p class="text-sm font-bold text-slate-900 truncate" title="{{ $dataset['organization']['name'] }}">{{ $dataset['organization']['name'] }}</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Tingkat Aksesibilitas</p>
                    <p class="text-sm font-bold text-emerald-600 flex items-center gap-1"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Terbuka (Public Access)</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/60">
                    <p class="text-xs text-slate-500 font-medium">Legalitas &amp; Status</p>
                    <p class="text-sm font-bold text-slate-900 flex items-center gap-1"><i data-lucide="file-check" class="w-3.5 h-3.5 text-emerald-600"></i> Berlaku Sah (Aktif)</p>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-6">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs flex flex-col md:flex-row gap-4 items-center justify-between">
            <div class="relative w-full md:w-96">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="search" placeholder="Cari judul SOP, nomor prosedur, atau kata kunci..." class="w-full pl-9 pr-4 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 focus:bg-white transition-all text-slate-800">
            </div>
            <div class="flex items-center gap-3">
                <select x-model="format" class="p-2 text-xs bg-slate-50 border border-slate-200 rounded-lg font-semibold text-slate-700 outline-none focus:border-rose-600">
                    <option value="all">Semua Format</option>
                    <template x-for="f in formats" :key="f"><option :value="f" x-text="f"></option></template>
                </select>
                <span class="text-xs text-slate-500 font-medium tabular-nums"><span x-text="filtered.length"></span> dokumen</span>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <template x-if="filtered.length === 0">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs space-y-2">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto"><i data-lucide="file-text" class="w-7 h-7"></i></div>
                <h3 class="text-base font-bold text-slate-800">Belum ada dokumen yang tercatat</h3>
                <p class="text-xs text-slate-500 max-w-lg mx-auto">Dataset ini belum memiliki berkas pada database. Dokumen sumber dapat ditambahkan melalui tabel <span class="font-mono">dataset_resources</span>.</p>
            </div>
        </template>

        <template x-if="filtered.length > 0">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="res in filtered" :key="res.id">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs hover:shadow-md transition space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0"><i data-lucide="file-text" class="w-5 h-5"></i></div>
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm" x-text="res.title"></h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5"><span x-text="res.document_number || ''"></span> <span x-show="res.document_year" x-text="'• ' + res.document_year"></span></p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200" x-text="res.format"></span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-2" x-text="res.description || 'Dokumen sumber resmi.'"></p>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                            <span class="text-slate-400 text-[11px]" x-text="formatSize(res.file_size_bytes)"></span>
                            <div class="flex items-center gap-2">
                                <button @click="preview = res" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold"><i data-lucide="eye" class="w-3.5 h-3.5"></i><span>Pratinjau</span></button>
                                <a :href="res.file_url" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-emerald-700 text-white font-semibold"><i data-lucide="download" class="w-3.5 h-3.5"></i><span>Unduh</span></a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <div x-show="preview" x-cloak class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4" @click.self="preview = null">
        <div class="bg-white rounded-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-900 text-sm truncate" x-text="preview?.title"></h3>
                    <p class="text-[11px] text-slate-500"><span x-text="preview?.format"></span> • <span x-text="preview?.document_number || '-'"></span></p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="preview?.file_url" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Buka Tab Baru</a>
                    <button @click="preview = null" class="p-2 rounded-lg hover:bg-slate-200 text-slate-500"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>
            </div>
            <div class="flex-1 min-h-[60vh] bg-slate-100">
                <template x-if="preview && isPdf(preview)">
                    <iframe :src="'/api/v1/pdf-proxy?url=' + encodeURIComponent(preview.file_url) + '#toolbar=1&navpanes=0'" class="w-full h-[70vh]" title="Pratinjau dokumen"></iframe>
                </template>
                <template x-if="preview && !isPdf(preview)">
                    <div class="h-[60vh] flex flex-col items-center justify-center text-center gap-3 text-slate-500 text-sm">
                        <i data-lucide="file-text" class="w-10 h-10 text-slate-400"></i>
                        <p>Pratinjau langsung hanya tersedia untuk berkas PDF.</p>
                        <a :href="preview?.file_url" target="_blank" class="text-emerald-700 font-semibold">Unduh / buka dokumen</a>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.__DOCUMENTS__ = {!! js_json(['resources' => $dataset['resources'] ?? []]) !!};
</script>
@endpush
