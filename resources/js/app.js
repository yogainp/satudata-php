import '@fontsource-variable/plus-jakarta-sans';
import Alpine from 'alpinejs';
import { refreshIcons } from './icons.js';

window.Alpine = Alpine;
window.refreshIcons = refreshIcons;

/* ------------------------------------------------------------------ */
/* Helper ECharts (lazy-loaded hanya ketika grafik dirender)           */
/* ------------------------------------------------------------------ */
const chartRegistry = new WeakMap();
let chartsModulePromise = null;

function loadCharts() {
    if (!chartsModulePromise) {
        chartsModulePromise = import('./charts.js');
    }
    return chartsModulePromise;
}

window.renderChart = async function (el, option) {
    if (!el) return null;
    const { renderChartInto } = await loadCharts();
    return renderChartInto(el, option, chartRegistry);
};

window.getChartInstance = function (el) {
    if (!el) return null;
    return chartRegistry.get(el) || null;
};

window.disposeChart = function (el) {
    if (!el) return;
    if (el._chartResizeObserver) {
        el._chartResizeObserver.disconnect();
        delete el._chartResizeObserver;
    }
    const chart = chartRegistry.get(el);
    if (chart) {
        chart.dispose();
        chartRegistry.delete(el);
    }
};

/* ------------------------------------------------------------------ */
/* Alat bantu format                                                   */
/* ------------------------------------------------------------------ */
window.fmtNumber = function (val, decimals = 2) {
    if (val === null || val === undefined || val === '' || isNaN(Number(val))) return '-';
    const num = Number(val);
    return num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: decimals });
};

window.fmtDelta = function (val, decimals = 2) {
    if (val === null || val === undefined || isNaN(Number(val))) return '0%';
    const num = Number(val);
    return `${num > 0 ? '+' : ''}${window.fmtNumber(num, decimals)}%`;
};

window.escapeHtml = function (value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

window.csrfHeaders = function (extra = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        ...extra,
    };
};

/* ------------------------------------------------------------------ */
/* Alpine: Navbar                                                      */
/* ------------------------------------------------------------------ */
Alpine.data('navbar', () => ({
    mobileMenuOpen: false,
    isSpeaking: false,
    handleGlobalSpeech() {
        if (!('speechSynthesis' in window)) {
            alert('Browser Anda belum mendukung Web Speech API bawaan.');
            return;
        }
        if (this.isSpeaking) {
            window.speechSynthesis.cancel();
            this.isSpeaking = false;
            return;
        }
        const text = 'Selamat datang di Portal Satu Data Kalimantan Barat. Portal resmi data deret waktu terverifikasi dari seluruh Organisasi Perangkat Daerah se-Kalimantan Barat. Temukan indikator pembangunan daerah, kedaulatan pangan, ekonomi, dan kesehatan yang siap dianalisis.';
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.rate = 1.0;
        utterance.onstart = () => { this.isSpeaking = true; };
        utterance.onend = () => { this.isSpeaking = false; };
        utterance.onerror = () => { this.isSpeaking = false; };
        window.speechSynthesis.speak(utterance);
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Hero Search                                                 */
/* ------------------------------------------------------------------ */
Alpine.data('heroSearch', () => ({
    query: '',
    results: [],
    open: false,
    searching: false,
    timer: null,
    controller: null,
    init() {
        this.$watch('query', (value) => {
            if (!value.trim()) {
                this.results = [];
                this.searching = false;
                return;
            }
            this.searching = true;
            clearTimeout(this.timer);
            if (this.controller) this.controller.abort();
            this.timer = setTimeout(async () => {
                this.controller = new AbortController();
                const keyword = value.trim();
                try {
                    const res = await fetch(`/api/v1/search?q=${encodeURIComponent(keyword)}&limit=8`, { signal: this.controller.signal });
                    if (!res.ok) return;
                    const json = await res.json();
                    if (Array.isArray(json.results)) this.results = json.results;
                } catch (err) {
                    /* biarkan hasil terakhir */
                } finally {
                    this.searching = false;
                }
            }, 200);
        });
    },
    submit() {
        const q = this.query.trim();
        window.location.href = q ? `/dataset?q=${encodeURIComponent(q)}` : '/dataset';
    },
    openDataset(slug) {
        this.open = false;
        window.location.href = `/dataset/${slug}`;
    },
    selectPill(keyword) {
        this.query = keyword;
        window.location.href = `/dataset?q=${encodeURIComponent(keyword)}`;
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Glossary                                                    */
/* ------------------------------------------------------------------ */
Alpine.data('glossary', () => ({
    items: [
        {
            key: 'YoY', label: 'YoY (Year-over-Year)', title: 'Year-over-Year (YoY)',
            badge: 'Pengukuran Laju Pertumbuhan Tahunan',
            desc: 'Metode membandingkan data pada suatu periode waktu (misal: Tahun 2024 atau Kuartal II-2024) dengan periode yang persis sama pada satu tahun sebelumnya (Tahun 2023 atau Kuartal II-2023). Ini sangat efektif untuk mengeliminasi dampak fluktuasi musiman (seperti Idul Fitri atau musim panen).',
            example: 'Pertumbuhan konsumsi ikan Kalbar tahun 2024 naik +3,2% (YoY) dibanding tahun 2023.',
        },
        {
            key: 'Disagregasi', label: 'Disagregasi Data', title: 'Disagregasi Data (Rincian per Kategori)',
            badge: 'Pengelompokan Rincian Indikator',
            desc: 'Pemecahan data makro ke dalam kelompok yang lebih rinci, misalnya berdasarkan jenis kelamin, kelompok usia, wilayah kabupaten/kota, atau jenis kategori indikator (seperti P0, P1, dan P2 pada kemiskinan).',
            example: 'Data kemiskinan makro dipecah menjadi P0 (persentase penduduk miskin), P1 (kedalaman kemiskinan), dan P2 (keparahan kemiskinan).',
        },
        {
            key: 'Tidy', label: 'Data Terstruktur', title: 'Data Rapi & Terstruktur (Tidy Data)',
            badge: 'Standar Format Data Terbuka',
            desc: 'Struktur tabel di mana setiap variabel membentuk satu kolom dan setiap pengamatan membentuk satu baris. Format ini bebas dari tumpukan berkas yang berantakan, serta langsung siap diolah dengan rumus Excel atau aplikasi analisis data tanpa perlu pembersihan manual.',
            example: 'Struktur kolom rapi: [Kode Wilayah | Nama Wilayah | Tahun | Nilai | Satuan | Status].',
        },
        {
            key: 'SDI', label: 'Perpres SDI 39/2019', title: 'Peraturan Presiden No. 39 Tahun 2019 (Satu Data Indonesia)',
            badge: 'Payung Hukum Tata Kelola Data Nasional',
            desc: 'Regulasi tata kelola data pemerintah untuk menghasilkan data yang akurat, mutakhir, terpadu, dan dapat dipertanggungjawabkan. Mewajibkan 4 prinsip utama: Standar Data, Metadata Baku (MSIND), Interoperabilitas (mudah dibagipakaikan via API), dan Kode Referensi Tunggal.',
            example: 'Setiap dataset di Satu Data Kalbar wajib memiliki definisi operasional, metode perhitungan, dan produsen data terdaftar.',
        },
        {
            key: 'Polaritas', label: 'Polaritas Indikator', title: 'Arah Capaian Indikator',
            badge: 'Arah Capaian (Positif / Negatif / Netral)',
            desc: 'Pedoman arti kenaikan sebuah angka statistik: (1) Positif: makin tinggi nilainya makin baik (contoh: IPM, Konsumsi Ikan, PDRB); (2) Negatif: makin tinggi nilainya makin perlu perhatian (contoh: Kemiskinan, Prevalensi Stunting, Pengangguran); (3) Netral: murni gambaran sebaran (contoh: Rasio Jenis Kelamin).',
            example: "Ketika angka kemiskinan turun -0,14%, sistem otomatis mewarnai HIJAU dan memberi label 'membaik'.",
        },
    ],
    activeItem: null,
    open(item) { this.activeItem = item; },
    close() { this.activeItem = null; },
}));

/* ------------------------------------------------------------------ */
/* Boot: muat modul halaman secara on-demand lalu jalankan Alpine      */
/* ------------------------------------------------------------------ */
document.addEventListener('alpine:initialized', () => window.refreshIcons());

let iconTimer = null;
const iconObserver = new MutationObserver((mutations) => {
    let hasPending = false;
    for (const m of mutations) {
        for (const node of m.addedNodes) {
            if (node.nodeType !== 1) continue;
            if ((node.tagName === 'I' && node.hasAttribute('data-lucide')) || node.querySelector?.('i[data-lucide]')) {
                hasPending = true;
                break;
            }
        }
        if (hasPending) break;
    }
    if (!hasPending) return;
    clearTimeout(iconTimer);
    iconTimer = setTimeout(() => window.refreshIcons(), 40);
});

const pageLoaders = [];
if (document.querySelector('[x-data^="catalogPage"]')) {
    pageLoaders.push(import('./pages/catalog.js'));
}
if (document.querySelector('[x-data^="releaseCalendar"]')) {
    pageLoaders.push(import('./pages/release-calendar.js'));
}
if (document.querySelector('[x-data^="datasetDetail"]')) {
    pageLoaders.push(import('./pages/dataset-detail.js'));
}
if (document.querySelector('[x-data^="directoryCatalog"], [x-data^="documentCollection"]')) {
    pageLoaders.push(import('./pages/dataset-misc.js'));
}
if (document.querySelector('[x-data^="analyticsStory"], [x-data^="crossExplorer"]')) {
    pageLoaders.push(import('./pages/analytics.js'));
}
if (document.querySelector('[x-data^="adminDatasets"], [x-data^="adminTopics"], [x-data^="adminIngestion"]')) {
    pageLoaders.push(import('./pages/admin.js'));
}

function boot() {
    Alpine.start();
    window.refreshIcons();
    iconObserver.observe(document.body, { childList: true, subtree: true });
}

if (pageLoaders.length === 0) {
    boot();
} else {
    Promise.all(pageLoaders).then(boot);
}
