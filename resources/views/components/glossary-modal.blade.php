<div x-data="glossary" class="contents">
    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 flex flex-col md:flex-row items-center justify-between gap-4 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                <i data-lucide="lightbulb" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="font-bold text-slate-900 text-sm">Kamus Kilat Istilah Statistik:</div>
                <div class="text-xs text-slate-500">Klik istilah berikut untuk memahami artinya secara instan</div>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <template x-for="item in items" :key="item.key">
                <button @click="open(item)" class="px-3.5 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-100 hover:text-emerald-900 text-slate-700 border border-slate-200/80 font-medium text-xs transition cursor-pointer" x-text="item.label"></button>
            </template>
        </div>
    </div>

    <div x-show="activeItem" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 animate-in" @click="close()">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 relative" @click.stop>
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center">
                        <i data-lucide="book-marked" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 leading-tight" x-text="activeItem?.title"></h3>
                        <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200" x-text="activeItem?.badge"></span>
                    </div>
                </div>
                <button @click="close()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="mt-4 space-y-3">
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="activeItem?.desc"></p>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 font-normal leading-relaxed">
                    <strong class="text-slate-900 block mb-1">💡 Contoh Penerapan di Kalbar:</strong>
                    <span x-text="activeItem?.example"></span>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                <button @click="close()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs rounded-xl transition cursor-pointer">Tutup Panduan</button>
            </div>
        </div>
    </div>
</div>
