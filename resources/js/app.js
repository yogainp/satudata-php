import '@fontsource-variable/plus-jakarta-sans';
import Alpine from 'alpinejs';
import * as echarts from 'echarts';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.echarts = echarts;

/* ------------------------------------------------------------------ */
/* Ikon Lucide (mengganti <i data-lucide="...">)                       */
/* ------------------------------------------------------------------ */
window.refreshIcons = function () {
    const pending = document.querySelectorAll('i[data-lucide]');
    if (pending.length === 0) return;
    createIcons({ icons, attrs: { 'stroke-width': 2 } });
};

/* ------------------------------------------------------------------ */
/* Helper ECharts                                                      */
/* ------------------------------------------------------------------ */
const chartRegistry = new WeakMap();

window.renderChart = function (el, option) {
    if (!el) return null;
    let chart = chartRegistry.get(el);
    if (!chart) {
        chart = echarts.init(el, null, { renderer: 'canvas' });
        chartRegistry.set(el, chart);
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(() => chart && chart.resize());
            ro.observe(el);
        }
    }
    chart.setOption(option, true);
    return chart;
};

window.getChartInstance = function (el) {
    if (!el) return null;
    return chartRegistry.get(el) || null;
};

window.disposeChart = function (el) {
    if (!el) return;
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
    const formatted = num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: decimals });
    return formatted;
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
/* Alpine: Catalog                                                     */
/* ------------------------------------------------------------------ */
Alpine.data('catalogPage', () => ({
    datasets: [],
    topics: [],
    organizations: [],
    searchQuery: '',
    selectedTopic: 'all',
    selectedOrg: 'all',
    selectedFreq: 'all',
    sortBy: 'updated',
    selectedSpatial: 'all',
    selectedCategoryFilter: 'all',
    selectedYearFilter: 'all',
    advancedOpen: false,
    isOrgModalOpen: false,
    orgModalSearch: '',
    currentPage: 1,
    itemsPerPage: 8,

    init() {
        const cfg = window.__CATALOG__ || {};
        this.datasets = cfg.datasets || [];
        this.topics = cfg.topics || [];
        this.organizations = cfg.organizations || [];
        this.searchQuery = cfg.initial?.search || '';
        this.selectedTopic = cfg.initial?.topic || 'all';
        this.selectedOrg = cfg.initial?.org || 'all';
        this.selectedFreq = cfg.initial?.freq || 'all';
        this.sortBy = cfg.initial?.sort || 'updated';
        this.selectedSpatial = cfg.initial?.spatial || 'all';
        this.selectedCategoryFilter = cfg.initial?.category || 'all';
        this.selectedYearFilter = cfg.initial?.year || 'all';
        this.advancedOpen = this.selectedSpatial !== 'all' || this.selectedCategoryFilter !== 'all' || this.selectedYearFilter !== 'all';

        const fields = ['searchQuery', 'selectedTopic', 'selectedOrg', 'selectedFreq', 'sortBy', 'selectedSpatial', 'selectedCategoryFilter', 'selectedYearFilter'];
        fields.forEach((f) => this.$watch(f, () => {
            this.currentPage = 1;
            this.syncUrl();
        }));
    },
    syncUrl() {
        const params = new URLSearchParams();
        if (this.searchQuery.trim()) params.set('q', this.searchQuery.trim());
        if (this.selectedTopic !== 'all') params.set('topic', this.selectedTopic);
        if (this.selectedOrg !== 'all') params.set('opd', this.selectedOrg);
        if (this.selectedFreq !== 'all') params.set('freq', this.selectedFreq);
        if (this.sortBy !== 'updated') params.set('sort', this.sortBy);
        if (this.selectedSpatial !== 'all') params.set('spatial', this.selectedSpatial);
        if (this.selectedCategoryFilter !== 'all') params.set('category', this.selectedCategoryFilter);
        if (this.selectedYearFilter !== 'all') params.set('year', this.selectedYearFilter);
        const qs = params.toString();
        window.history.replaceState(null, '', qs ? `/dataset?${qs}` : '/dataset');
    },
    get availableFrequencies() {
        const set = new Set();
        this.datasets.forEach((d) => { if (d.frequency) set.add(String(d.frequency).toLowerCase()); });
        if (set.size === 0) return ['tahunan', 'semesteran', 'kuartalan', 'bulanan'];
        return Array.from(set);
    },
    get availableYears() {
        const set = new Set();
        this.datasets.forEach((d) => (d.coverage_years || []).forEach((y) => set.add(Number(y))));
        return Array.from(set).sort((a, b) => b - a);
    },
    get filtered() {
        const q = this.searchQuery.trim().toLowerCase();
        const yrFilter = this.selectedYearFilter !== 'all' ? Number(this.selectedYearFilter) : null;
        let list = this.datasets.filter((d) => {
            if (q) {
                const hay = `${d.title} ${d.description} ${d.organization.name} ${d.topic.name}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            if (this.selectedTopic !== 'all' && d.topic.slug !== this.selectedTopic) return false;
            if (this.selectedOrg !== 'all') {
                const slug = d.organization.slug || '';
                if (!(slug === this.selectedOrg || slug.includes(this.selectedOrg))) return false;
            }
            if (this.selectedFreq !== 'all' && String(d.frequency).toLowerCase() !== String(this.selectedFreq).toLowerCase()) return false;
            if (this.selectedSpatial === 'spatial' && !d.has_spatial) return false;
            if (this.selectedSpatial === 'non-spatial' && d.has_spatial) return false;
            if (this.selectedCategoryFilter === 'has_categories' && !d.has_categories) return false;
            if (this.selectedCategoryFilter === 'single' && d.has_categories) return false;
            if (yrFilter !== null && !(d.coverage_years || []).map(Number).includes(yrFilter)) return false;
            return true;
        });
        if (this.sortBy === 'title') list = [...list].sort((a, b) => a.title.localeCompare(b.title, 'id'));
        else if (this.sortBy === 'yoy') list = [...list].sort((a, b) => (b.deltaYoY || 0) - (a.deltaYoY || 0));
        return list;
    },
    get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.itemsPerPage)); },
    get safePage() { return Math.max(1, Math.min(this.currentPage, this.totalPages)); },
    get paginated() {
        const start = (this.safePage - 1) * this.itemsPerPage;
        return this.filtered.slice(start, start + this.itemsPerPage);
    },
    get paginationItems() {
        const total = this.totalPages;
        const current = this.safePage;
        if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
        if (current <= 4) return [1, 2, 3, 4, 5, 'ellipsis-end', total];
        if (current >= total - 3) return [1, 'ellipsis-start', total - 4, total - 3, total - 2, total - 1, total];
        return [1, 'ellipsis-start', current - 1, current, current + 1, 'ellipsis-end', total];
    },
    get hasActiveFilters() {
        return this.searchQuery !== '' || this.selectedTopic !== 'all' || this.selectedOrg !== 'all' || this.selectedFreq !== 'all'
            || this.selectedSpatial !== 'all' || this.selectedCategoryFilter !== 'all' || this.selectedYearFilter !== 'all';
    },
    get filteredOrgsInModal() {
        const q = this.orgModalSearch.trim().toLowerCase();
        if (!q) return this.organizations;
        return this.organizations.filter((o) => o.name.toLowerCase().includes(q) || o.slug.toLowerCase().includes(q));
    },
    resetFilters() {
        this.searchQuery = '';
        this.selectedTopic = 'all';
        this.selectedOrg = 'all';
        this.selectedFreq = 'all';
        this.selectedSpatial = 'all';
        this.selectedCategoryFilter = 'all';
        this.selectedYearFilter = 'all';
        this.sortBy = 'updated';
        this.currentPage = 1;
    },
    goToPage(p) {
        this.currentPage = Math.max(1, Math.min(this.totalPages, p));
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    minYear(d) { const y = (d.coverage_years || []).map(Number); return y.length ? Math.min(...y) : 2019; },
    maxYear(d) { const y = (d.coverage_years || []).map(Number); return y.length ? Math.max(...y) : 2025; },
    yearSpan(d) { return this.maxYear(d) - this.minYear(d) + 1; },
    topicName(slug) { return (this.topics.find((t) => t.slug === slug) || {}).name || slug; },
    orgName(slug) { return (this.organizations.find((o) => o.slug === slug) || {}).name || slug; },
    setTopic(slug) { this.selectedTopic = slug; this.currentPage = 1; },
    deltaClass(d) {
        const val = d.deltaYoY;
        if (val === null || val === undefined || Math.abs(val) < 0.001) return 'bg-slate-100 text-slate-700 border-slate-200';
        const positive = val > 0;
        let good = positive;
        if (d.polarity === 'negative') good = !positive;
        return good ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200';
    },
    deltaLabel(d) {
        const val = Number(d.deltaYoY || 0);
        return `${val > 0 ? '+' : ''}${window.fmtNumber(val, 2)}%`;
    },
    downloadDataset(d) {
        if (d.nature === 'DIRECTORY_CATALOG' || d.nature === 'DOCUMENT_COLLECTION') {
            window.location.href = `/dataset/${d.slug}`;
            return;
        }
        window.open(`/api/v1/datasets/${d.slug}/export?format=csv`, '_blank');
    },
    qualityClass(tier) {
        return { A: 'bg-emerald-50 text-emerald-800 border-emerald-200', B: 'bg-amber-50 text-amber-800 border-amber-200', C: 'bg-slate-100 text-slate-700 border-slate-200', D: 'bg-rose-50 text-rose-800 border-rose-200' }[tier] || 'bg-slate-100 text-slate-700 border-slate-200';
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Release Calendar                                            */
/* ------------------------------------------------------------------ */
Alpine.data('releaseCalendar', () => ({
    items: [],
    total: 0,
    page: 1,
    totalPages: 1,
    stats: null,
    producers: [],
    periodicities: [],
    monthNames: [],
    currentMonth: 1,
    currentMonthName: '',
    month: 'all',
    producer: 'all',
    periodicity: 'all',
    search: '',
    viewMode: 'cards',
    loading: false,
    detailOpen: false,
    detailLoading: false,
    detailItem: null,
    timer: null,

    init() {
        const cfg = window.__RELEASE__ || {};
        this.items = cfg.firstPage?.items || [];
        this.total = cfg.firstPage?.total || 0;
        this.page = cfg.firstPage?.page || 1;
        this.totalPages = cfg.firstPage?.totalPages || 1;
        this.stats = cfg.stats || null;
        this.producers = cfg.producers || [];
        this.periodicities = cfg.periodicities || [];
        this.monthNames = cfg.monthNames || [];
        this.currentMonth = cfg.currentMonth || 1;
        this.currentMonthName = cfg.currentMonthName || '';
        const fields = ['month', 'producer', 'periodicity', 'search'];
        fields.forEach((f) => this.$watch(f, () => {
            this.page = 1;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.fetchItems(), 250);
        }));
        this.$watch('viewMode', () => {
            this.page = 1;
            this.fetchItems();
        });
    },
    get pageSize() { return this.viewMode === 'cards' ? 24 : 50; },
    get queryParams() {
        const p = new URLSearchParams();
        p.set('month', this.month);
        p.set('producer', this.producer);
        p.set('periodicity', this.periodicity);
        if (this.search.trim()) p.set('search', this.search.trim());
        return p;
    },
    get exportUrl() {
        const p = this.queryParams;
        return `/api/v1/release-calendar/export?${p.toString()}`;
    },
    async fetchItems() {
        this.loading = true;
        try {
            const p = this.queryParams;
            p.set('page', this.page);
            p.set('pageSize', this.pageSize);
            const res = await fetch(`/api/v1/release-calendar?${p.toString()}`);
            const json = await res.json();
            if (json.status === 'success') {
                this.items = json.data.items;
                this.total = json.data.total;
                this.totalPages = json.data.totalPages;
                this.page = json.data.page;
            }
        } catch (e) { /* diamkan */ } finally { this.loading = false; }
    },
    goPage(p) {
        this.page = Math.max(1, Math.min(this.totalPages, p));
        this.fetchItems();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    resetFilters() {
        this.month = 'all'; this.producer = 'all'; this.periodicity = 'all'; this.search = '';
    },
    async openDetail(item) {
        this.detailOpen = true;
        this.detailLoading = true;
        this.detailItem = item;
        try {
            const res = await fetch(`/api/v1/release-calendar/${encodeURIComponent(item.id)}`);
            if (res.ok) this.detailItem = await res.json();
        } catch (e) { /* keep card */ } finally { this.detailLoading = false; }
    },
    monthListLabel(months) {
        return (months || []).map((m) => this.monthNames[m - 1]).filter(Boolean).join(', ') || '-';
    },
    classificationLabel(c) { return c ? c : 'Tidak Disebutkan'; },
    classificationClass(c) {
        if (!c) return 'text-slate-600 bg-slate-100 border-slate-200';
        if (String(c).toLowerCase() === 'tertutup') return 'text-rose-700 bg-rose-50 border-rose-200';
        return 'text-emerald-700 bg-emerald-50 border-emerald-200';
    },
    detailDefinition() { return this.detailItem?.definition ?? this.detailItem?.definitionSnippet ?? ''; },
    detailConcept() { return this.detailItem?.concept ?? ''; },
    detailRefs() { return this.detailItem?.sourceRefs || {}; },
    requestOpen: false,
    requestSubmitting: false,
    requestSuccess: false,
    requestTicket: '',
    requestError: '',
    requestForm: { type: 'request', release_item_id: '', subject: '', requester_name: '', requester_email: '', organization: '', description: '' },
    openRequestModal(item = null) {
        this.requestSuccess = false;
        this.requestError = '';
        this.requestTicket = '';
        if (item) {
            this.requestForm = {
                type: 'release_notify',
                release_item_id: String(item.id || ''),
                subject: `Permintaan Rilis: ${item.title}`,
                requester_name: '',
                requester_email: '',
                organization: '',
                description: `Mohon informasi/notifikasi terkait publikasi indikator "${item.title}" dari ${item.producer || 'OPD terkait'} (jadwal: ${item.scheduleRaw || 'belum dijadwalkan'}).`,
            };
        } else {
            this.requestForm = { type: 'request', release_item_id: '', subject: '', requester_name: '', requester_email: '', organization: '', description: '' };
        }
        this.requestOpen = true;
    },
    async submitDataRequest() {
        this.requestSubmitting = true;
        this.requestError = '';
        try {
            const res = await fetch('/api/v1/data-requests', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify(this.requestForm),
            });
            const json = await res.json();
            if (!res.ok) {
                this.requestError = json.message || 'Gagal mengirim permintaan. Mohon periksa isian Anda.';
                return;
            }
            this.requestTicket = json.data?.ticket_code || 'REQ-OK';
            this.requestSuccess = true;
        } catch (e) {
            this.requestError = 'Terjadi gangguan jaringan. Silakan coba lagi.';
        } finally {
            this.requestSubmitting = false;
        }
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Admin Dashboard                                             */
/* ------------------------------------------------------------------ */
Alpine.define = Alpine.define || null;

/* ------------------------------------------------------------------ */
/* Alpine: Dataset Detail                                              */
/* ------------------------------------------------------------------ */
Alpine.data('datasetDetail', () => ({
    dataset: { records: [], categories: [], organization: {}, topic: {} },
    regions: [],
    svgPaths: [],
    provinceCode: '6100',
    provinceName: 'Provinsi Kalimantan Barat',
    presentation: {
        layout: 'region_by_year',
        default_tab: 'table',
        province_position: 'bottom',
        row_sort: 'bps_code',
        decimals: 2,
        footnote: '',
        show_chart: true,
        show_map: true,
        show_ranking: true,
        show_compare: true,
        show_narrative: true,
    },
    narratives: { executive: null, public: null, journalist: null },

    activeTab: 'table',
    tableSubView: 'matrix',
    matrixLayout: 'region_by_year',
    matrixYear: null,
    matrixSort: 'bps_code',
    matrixSearch: '',
    chartSubView: 'trend',
    isPresenterMode: false,
    isDownloadOpen: false,
    isInfographicOpen: false,
    isCitationOpen: false,
    citationFormat: 'apa',
    citationCopied: false,
    isApiModalOpen: false,
    apiSnippetLang: 'curl',
    apiCopiedKey: '',
    isReportModalOpen: false,
    reportForm: { requester_name: '', requester_email: '', organization: '', description: '' },
    reportSubmitting: false,
    reportSuccess: false,
    reportTicket: '',
    reportError: '',
    shareCopied: false,
    matrixCopied: false,
    isSpeaking: false,
    tone: 'executive',
    isGeneratingNarrative: false,
    selectedCategoryCode: '',
    compareRegions: ['6101', '6171'],
    compareAddCode: '',
    comparePalette: ['#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48'],

    compositionRegion: '6100',
    compositionMode: 'stacked',

    mapYear: null,
    mapHover: null,
    showCapitals: false,

    rankingYear: null,
    rankingCategory: '',
    rankingSort: 'best_first',

    tableSearch: '',
    tableRegion: 'all',
    tableYear: 'all',
    tableCategory: 'all',
    tableStatus: 'all',
    tableSortBy: 'year',
    tableSortDesc: true,
    tablePage: 1,
    tablePageSize: 15,

    infographicRatio: '1:1',
    infographicTheme: 'emerald',
    isGeneratingImage: false,

    init() {
        const cfg = window.__DATASET__ || {};
        this.dataset = cfg.dataset || this.dataset;
        this.regions = cfg.regions || [];
        this.svgPaths = cfg.svgPaths || [];
        this.provinceCode = cfg.provinceCode || '6100';
        this.provinceName = cfg.provinceName || 'Provinsi Kalimantan Barat';
        if (cfg.presentation) this.presentation = { ...this.presentation, ...cfg.presentation };
        this.activeTab = this.presentation.default_tab || 'table';
        this.matrixLayout = this.presentation.layout || 'region_by_year';
        this.matrixSort = this.presentation.row_sort || 'bps_code';
        this.narratives = cfg.narratives || this.narratives;
        this.selectedCategoryCode = (this.dataset.categories && this.dataset.categories[0]) ? this.dataset.categories[0].code : '';
        this.rankingCategory = this.selectedCategoryCode;
        this.compositionRegion = this.provinceCode;
        this.mapYear = this.latestKabYear;
        this.rankingYear = this.latestYear;
        this.matrixYear = this.latestYear;

        // Pulihkan state dari URL query (?tab=...&cat=...&year=...&regions=...)
        const params = new URLSearchParams(window.location.search);
        const qTab = params.get('tab');
        if (qTab && ['table', 'chart', 'ranking', 'map', 'compare', 'sdi'].includes(qTab)) {
            this.activeTab = qTab;
        }
        const qCat = params.get('cat');
        if (qCat && this.hasCategories && this.categories.some((c) => c.code === qCat)) {
            this.selectedCategoryCode = qCat;
            this.rankingCategory = qCat;
        }
        const qYear = Number(params.get('year'));
        if (qYear && this.availableYears.includes(qYear)) {
            this.mapYear = qYear;
            this.rankingYear = qYear;
            this.matrixYear = qYear;
        }
        const qRegions = params.get('regions');
        if (qRegions) {
            const validCodes = new Set(this.distinctRegions.map((r) => r.code));
            const parsed = qRegions.split(',').map((s) => s.trim()).filter((c) => validCodes.has(c)).slice(0, 5);
            if (parsed.length > 0) this.compareRegions = parsed;
        } else {
            const kabCodes = this.distinctRegions.filter((r) => r.code !== this.provinceCode).map((r) => r.code);
            if (kabCodes.length >= 2 && (!kabCodes.includes(this.compareRegions[0]) || !kabCodes.includes(this.compareRegions[1]))) {
                this.compareRegions = [kabCodes[0], kabCodes[1]];
            }
        }

        const rerender = () => {
            this.syncUrlState();
            this.$nextTick(() => this.renderActiveChart());
        };
        this.$watch('activeTab', rerender);
        this.$watch('chartSubView', rerender);
        this.$watch('compareRegions', rerender);
        this.$watch('mapYear', () => this.syncUrlState());
        this.$watch('rankingYear', () => this.syncUrlState());
        this.$watch('compositionRegion', rerender);
        this.$watch('compositionMode', rerender);
        this.$watch('selectedCategoryCode', () => {
            this.syncUrlState();
            this.$nextTick(() => {
                this.mapYear = this.latestKabYear;
                this.rankingYear = this.latestYear;
                this.rankingCategory = this.selectedCategoryCode;
                this.renderActiveChart();
            });
        });
        window.addEventListener('resize', () => this.renderActiveChart());
        this.$nextTick(() => this.renderActiveChart());
    },

    syncUrlState() {
        const params = new URLSearchParams();
        if (this.activeTab && this.activeTab !== (this.presentation.default_tab || 'table')) params.set('tab', this.activeTab);
        if (this.hasCategories && this.selectedCategoryCode && this.selectedCategoryCode !== this.categories[0]?.code) params.set('cat', this.selectedCategoryCode);
        if (this.activeTab === 'map' && this.mapYear && this.mapYear !== this.latestKabYear) params.set('year', String(this.mapYear));
        if (this.activeTab === 'ranking' && this.rankingYear && this.rankingYear !== this.latestYear) params.set('year', String(this.rankingYear));
        if (this.activeTab === 'compare' && this.compareRegions.length > 0) params.set('regions', this.compareRegions.join(','));
        const qs = params.toString();
        const url = qs ? `${window.location.pathname}?${qs}` : window.location.pathname;
        window.history.replaceState({}, '', url);
    },
    async copyShareUrl() {
        this.syncUrlState();
        await this.copyText(window.location.href, 'share');
        this.shareCopied = true;
        setTimeout(() => { this.shareCopied = false; }, 2000);
    },
    async copyText(text, key = '') {
        try {
            await navigator.clipboard.writeText(text);
        } catch (e) {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
        }
        if (key) {
            this.apiCopiedKey = key;
            setTimeout(() => { if (this.apiCopiedKey === key) this.apiCopiedKey = ''; }, 2000);
        }
    },
    regionNameByCode(code) {
        const found = this.distinctRegions.find((r) => r.code === code);
        return found ? found.name : (code === this.provinceCode ? this.provinceName : code);
    },
    addCompareRegion() {
        if (!this.compareAddCode || this.compareRegions.length >= 5 || this.compareRegions.includes(this.compareAddCode)) return;
        this.compareRegions = [...this.compareRegions, this.compareAddCode];
        this.compareAddCode = '';
    },
    removeCompareRegion(code) {
        if (this.compareRegions.length <= 1) return;
        this.compareRegions = this.compareRegions.filter((c) => c !== code);
    },
    get citationText() {
        const org = this.dataset.organization?.name || 'Pemerintah Provinsi Kalimantan Barat';
        const title = this.dataset.title || '';
        const year = this.latestYear;
        const url = `${window.location.origin}/dataset/${this.dataset.slug}`;
        const today = new Date();
        const accessedId = today.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        const accessedEn = today.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
        if (this.citationFormat === 'ieee') {
            return `${org}, "${title}," Portal Satu Data Kalimantan Barat, ${year}. [Online]. Available: ${url}. [Accessed: ${accessedEn}].`;
        }
        if (this.citationFormat === 'sdi') {
            return `Sumber: ${org}. (${year}). ${title} (${this.dataset.unit}). Portal Resmi Satu Data Kalimantan Barat — Dinas Komunikasi dan Informatika Provinsi Kalimantan Barat. Diakses pada ${accessedId} melalui ${url}.`;
        }
        if (this.citationFormat === 'bibtex') {
            const key = String(this.dataset.slug || 'dataset').replace(/[^a-z0-9]/gi, '_') + '_' + year;
            return `@misc{${key},\n  author = {{${org}}},\n  title = {{${title}}},\n  year = {${year}},\n  publisher = {Portal Satu Data Kalimantan Barat},\n  howpublished = {\\url{${url}}},\n  note = {Diakses: ${accessedId}}\n}`;
        }
        return `${org}. (${year}). ${title} [Dataset]. Portal Satu Data Kalimantan Barat. Diakses ${accessedId}, dari ${url}`;
    },
    async copyCitation() {
        await this.copyText(this.citationText);
        this.citationCopied = true;
        setTimeout(() => { this.citationCopied = false; }, 2000);
    },
    get apiEndpointUrl() {
        return `${window.location.origin}/api/v1/datasets/${this.dataset.slug}`;
    },
    get apiSnippetCode() {
        const base = window.location.origin;
        const slug = this.dataset.slug;
        if (this.apiSnippetLang === 'python') {
            return `import pandas as pd\n\nurl = "${base}/api/v1/datasets/${slug}/export?format=csv"\ndf = pd.read_csv(url)\nprint(df.head())`;
        }
        if (this.apiSnippetLang === 'r') {
            return `url <- "${base}/api/v1/datasets/${slug}/export?format=csv"\ndf <- read.csv(url)\nhead(df)`;
        }
        if (this.apiSnippetLang === 'js') {
            return `const res = await fetch("${base}/api/v1/datasets/${slug}");\nconst { data } = await res.json();\nconsole.log(data.title, data.records.slice(0, 5));`;
        }
        return `curl -s "${base}/api/v1/datasets/${slug}" | jq '.data.records[:5]'`;
    },
    async submitCorrection() {
        this.reportSubmitting = true;
        this.reportError = '';
        try {
            const res = await fetch('/api/v1/data-requests', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({
                    type: 'correction',
                    dataset_slug: this.dataset.slug,
                    subject: `Koreksi Data: ${this.dataset.title}`,
                    ...this.reportForm,
                }),
            });
            const json = await res.json();
            if (!res.ok) {
                this.reportError = json.message || 'Gagal mengirim laporan. Periksa isian Anda.';
                return;
            }
            this.reportTicket = json.data?.ticket_code || 'REQ-OK';
            this.reportSuccess = true;
            this.reportForm = { requester_name: '', requester_email: '', organization: '', description: '' };
        } catch (e) {
            this.reportError = 'Terjadi gangguan jaringan. Silakan coba lagi.';
        } finally {
            this.reportSubmitting = false;
        }
    },
    downloadChartPNG(elId, suffix = 'grafik') {
        const el = document.getElementById(elId);
        const chart = window.getChartInstance(el);
        if (!chart) return;
        const dataUrl = chart.getDataURL({ type: 'png', pixelRatio: 2, backgroundColor: '#ffffff' });
        const a = document.createElement('a');
        a.href = dataUrl;
        a.download = `${this.dataset.slug}_${suffix}.png`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    },
    async copyMatrixTable() {
        const model = this.matrixModel;
        const header = [model.rowHeader, ...model.columns.map((c) => c.label)].join('\t');
        const body = model.rows.map((r) => [
            `${r.code} ${r.label}`,
            ...model.columns.map((c) => {
                const cell = r.cells[c.key];
                if (!cell) return '-';
                return cell.display + (cell.provisional ? ' **' : '');
            }),
        ].join('\t'));
        await this.copyText([header, ...body].join('\n'));
        this.matrixCopied = true;
        setTimeout(() => { this.matrixCopied = false; }, 2000);
    },

    /* ---------------- Data derivations ---------------- */
    get categories() { return this.dataset.categories || []; },
    get hasCategories() { return Boolean(this.dataset.has_categories) && this.categories.length > 0; },
    get records() { return this.dataset.records || []; },

    get currentCategoryRecords() {
        if (!this.hasCategories) return this.records;
        const matched = this.records.filter((r) => r.category_code === this.selectedCategoryCode);
        if (matched.length > 0) {
            const defaultCode = this.categories[0]?.code;
            if (this.selectedCategoryCode === defaultCode) {
                const matchedYears = new Set(matched.map((r) => r.year));
                const unassigned = this.records.filter((r) => !r.category_code && !matchedYears.has(r.year));
                if (unassigned.length > 0) {
                    return [...matched, ...unassigned].sort((a, b) => a.year - b.year);
                }
            }
            return matched;
        }
        const hasAnyTagged = this.records.some((r) => Boolean(r.category_code));
        if (!hasAnyTagged) return this.records;
        return matched;
    },

    get availableYears() {
        const source = this.currentCategoryRecords.length > 0 ? this.currentCategoryRecords : this.records;
        const set = new Set();
        source.forEach((r) => set.add(Number(r.year)));
        return Array.from(set).sort((a, b) => a - b);
    },
    get latestYear() {
        const years = this.availableYears;
        return years.length ? years[years.length - 1] : new Date().getFullYear();
    },
    get availableKabYears() {
        const set = new Set();
        this.currentCategoryRecords.filter((r) => r.region_code !== this.provinceCode).forEach((r) => set.add(Number(r.year)));
        return Array.from(set).sort((a, b) => a - b);
    },
    get latestKabYear() {
        const years = this.availableKabYears;
        return years.length ? years[years.length - 1] : this.latestYear;
    },
    get latestKabRecords() {
        const year = this.latestKabYear;
        return this.currentCategoryRecords.filter((r) => Number(r.year) === year && r.region_code !== this.provinceCode);
    },
    get highestRegion() {
        const sorted = [...this.latestKabRecords].sort((a, b) => b.value - a.value);
        return sorted[0] || null;
    },
    get lowestRegion() {
        const sorted = [...this.latestKabRecords].sort((a, b) => b.value - a.value);
        return sorted[sorted.length - 1] || null;
    },
    get disparityGap() {
        const h = this.highestRegion, l = this.lowestRegion;
        return h && l ? Number((h.value - l.value).toFixed(2)) : 0;
    },
    get provSeriesData() {
        return this.availableYears.map((yr) => {
            const rec = this.currentCategoryRecords.find((r) => r.region_code === this.provinceCode && Number(r.year) === yr);
            return rec ? rec.value : 0;
        });
    },
    get seriesCompare() {
        const years = this.availableYears;
        const build = (code) => years.map((yr) => {
            const rec = this.currentCategoryRecords.find((r) => r.region_code === code && Number(r.year) === yr);
            return rec ? rec.value : null;
        });
        return this.compareRegions.map((code, idx) => ({
            name: this.regionNameByCode(code),
            data: build(code),
            color: this.comparePalette[idx % this.comparePalette.length],
        }));
    },
    get distinctRegions() {
        if (this.regions.length > 0) return this.regions;
        const lookup = {};
        this.records.forEach((r) => { if (r.region_code && !lookup[r.region_code]) lookup[r.region_code] = r.region_name || r.region_code; });
        return Object.entries(lookup).map(([code, name]) => ({ code, name }));
    },
    get activeNarrative() {
        return this.narratives[this.tone] || { headline: '', narrative_body: '' };
    },

    /* ---------------- Narrative & TTS ---------------- */
    async changeTone(newTone) {
        this.tone = newTone;
        await this.fetchNarrative(newTone);
    },
    async changeCategory(code) {
        this.selectedCategoryCode = code;
        await this.fetchNarrative(this.tone);
    },
    async fetchNarrative(tone) {
        this.isGeneratingNarrative = true;
        try {
            const res = await fetch('/api/v1/narrative/generate', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({ slug: this.dataset.slug, tone, categoryCode: this.selectedCategoryCode }),
            });
            if (res.ok) {
                const json = await res.json();
                if (json.data) {
                    this.narratives = { ...this.narratives, [tone]: { headline: json.data.headline, narrative_body: json.data.narrative_body, key_takeaways: json.data.key_takeaways, provider: json.data.provider } };
                }
            }
        } catch (e) { /* keep previous narrative */ } finally { this.isGeneratingNarrative = false; }
    },
    toggleSpeech() {
        if (!('speechSynthesis' in window)) { alert('Browser Anda belum mendukung Web Speech API.'); return; }
        if (this.isSpeaking) { window.speechSynthesis.cancel(); this.isSpeaking = false; return; }
        const n = this.activeNarrative;
        const text = n ? `${n.headline}. ${n.narrative_body}` : `${this.dataset.title}. Capaian terkini adalah ${this.dataset.latestRecord?.value} ${this.dataset.unit}.`;
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.onstart = () => { this.isSpeaking = true; };
        utterance.onend = () => { this.isSpeaking = false; };
        utterance.onerror = () => { this.isSpeaking = false; };
        window.speechSynthesis.speak(utterance);
    },

    /* ---------------- Charts ---------------- */
    renderActiveChart() {
        if (this.activeTab === 'chart') {
            if (this.chartSubView === 'composition' && this.hasCategories) this.renderCompositionChart();
            else this.renderMainTrendChart();
        } else if (this.activeTab === 'compare') {
            this.renderCompareChart();
        }
    },
    trendOption(years, series, unit) {
        return {
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'cross', crossStyle: { color: '#999' } },
                formatter: (params) => {
                    if (!Array.isArray(params) || params.length === 0) return '';
                    let html = `<div style="font-size:12px; font-weight:bold; margin-bottom:4px;">Tahun ${params[0].axisValue}</div>`;
                    params.forEach((item) => {
                        const val = window.fmtNumber(item.value, 2);
                        html += `<div style="display:flex; align-items:center; justify-content:space-between; gap:16px; font-size:11px; margin-top:2px;"><span>${item.marker} ${item.seriesName}</span><span style="font-family:'Plus Jakarta Sans', system-ui, sans-serif; font-weight:700; font-variant-numeric:tabular-nums;">${val} ${unit}</span></div>`;
                    });
                    return html;
                },
            },
            legend: { data: series.map((s) => s.name), bottom: 0, textStyle: { color: '#475569', fontSize: 11, fontFamily: "'Plus Jakarta Sans', system-ui, sans-serif" } },
            grid: { left: '3%', right: '4%', bottom: '14%', top: '8%', containLabel: true },
            xAxis: { type: 'category', data: years.map(String), axisLine: { lineStyle: { color: '#cbd5e1' } }, axisLabel: { color: '#64748b', fontSize: 11 } },
            yAxis: { type: 'value', scale: true, boundaryGap: ['5%', '5%'], name: unit, nameTextStyle: { color: '#64748b', fontSize: 11 }, axisLine: { show: false }, axisTick: { show: false }, splitLine: { lineStyle: { color: '#f1f5f9' } }, axisLabel: { color: '#64748b', fontSize: 11, formatter: (v) => window.fmtNumber(v, 2) } },
            dataZoom: [{ type: 'inside', start: 0, end: 100 }],
            series: series.map((s) => ({
                name: s.name, type: s.type || 'line', data: s.data, smooth: true,
                itemStyle: { color: s.color || '#059669' }, lineStyle: { width: 3 }, symbolSize: 6, connectNulls: false,
            })),
        };
    },
    renderMainTrendChart() {
        const el = document.getElementById('detailTrendChart');
        if (!el) return;
        const name = `${this.provinceName} (${this.hasCategories ? this.selectedCategoryCode : 'Agregat'})`;
        window.renderChart(el, this.trendOption(this.availableYears, [{ name, data: this.provSeriesData, color: '#059669', type: 'line' }], this.dataset.unit));
    },
    renderCompareChart() {
        const el = document.getElementById('detailCompareChart');
        if (!el) return;
        window.renderChart(el, this.trendOption(this.availableYears, this.seriesCompare.map((s) => ({ ...s, type: 'line' })), this.dataset.unit));
    },
    renderCompositionChart() {
        const el = document.getElementById('detailCompositionChart');
        if (!el) return;
        const palette = ['#059669', '#2563eb', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#4b5563'];
        const targetRecords = this.records.filter((r) => r.region_code === this.compositionRegion);
        const years = this.availableYears;
        const stacked = this.compositionMode === 'stacked';
        const cats = this.categories;
        const series = cats.map((cat, idx) => ({
            name: `${cat.code} - ${cat.name}`,
            type: 'bar',
            stack: stacked ? 'total' : undefined,
            data: years.map((year) => {
                const found = targetRecords.find((r) => Number(r.year) === year && (r.category_code === cat.code || r.category_id === cat.id));
                return found ? found.value : 0;
            }),
            itemStyle: { color: palette[idx % palette.length], borderRadius: stacked ? (idx === cats.length - 1 ? [6, 6, 0, 0] : [0, 0, 0, 0]) : [6, 6, 0, 0] },
            emphasis: { focus: 'series' },
        }));
        window.renderChart(el, {
            tooltip: {
                trigger: 'axis', axisPointer: { type: 'shadow' },
                formatter: (params) => {
                    if (!Array.isArray(params) || params.length === 0) return '';
                    let total = 0;
                    params.forEach((i) => { total += Number(i.value) || 0; });
                    let html = `<div style="font-size:12px; font-weight:bold; margin-bottom:6px; color:#1e293b;">Tahun ${params[0].axisValue}</div>`;
                    params.forEach((item) => {
                        const formatted = window.fmtNumber(item.value, 2);
                        const pct = total > 0 ? ((item.value / total) * 100).toFixed(1) : '0';
                        html += `<div style="display:flex; align-items:center; justify-content:space-between; gap:16px; font-size:11px; margin-top:3px;"><span>${item.marker} ${item.seriesName}</span><span style="font-weight:700; color:#0f172a;">${formatted} ${this.dataset.unit} <span style="color:#64748b; font-weight:normal;">(${pct}%)</span></span></div>`;
                    });
                    if (stacked && params.length > 1) {
                        html += `<div style="margin-top:6px; padding-top:6px; border-top:1px dashed #cbd5e1; display:flex; justify-content:space-between; font-weight:bold; font-size:11px;"><span>Total Akumulasi:</span><span style="color:#059669;">${window.fmtNumber(total, 2)} ${this.dataset.unit}</span></div>`;
                    }
                    return html;
                },
            },
            legend: { top: 0, textStyle: { color: '#475569', fontSize: 11 } },
            grid: { left: '3%', right: '4%', bottom: '10%', top: '16%', containLabel: true },
            xAxis: { type: 'category', data: years.map(String), axisLine: { lineStyle: { color: '#cbd5e1' } }, axisLabel: { color: '#64748b', fontSize: 11 } },
            yAxis: { type: 'value', name: this.dataset.unit, nameTextStyle: { color: '#64748b', fontSize: 11 }, splitLine: { lineStyle: { color: '#f1f5f9' } }, axisLabel: { color: '#64748b', fontSize: 11, formatter: (v) => window.fmtNumber(v, 1) } },
            series,
        });
    },

    /* ---------------- Choropleth ---------------- */
    get mapData() {
        const year = this.mapYear ?? this.latestKabYear;
        return this.currentCategoryRecords.filter((r) => Number(r.year) === year && r.region_code !== this.provinceCode).map((r) => ({ code: r.region_code, name: r.region_name || r.region_code, value: Number(r.value) }));
    },
    get mapValues() { return this.mapData.map((d) => d.value).filter((v) => !isNaN(v)); },
    get mapMin() { return this.mapValues.length ? Math.min(...this.mapValues) : 0; },
    get mapMax() { return this.mapValues.length ? Math.max(...this.mapValues) : 100; },
    mapColor(val) {
        if (val === undefined || val === null || isNaN(val)) return '#e2e8f0';
        const range = (this.mapMax - this.mapMin) || 1;
        const ratio = Math.max(0, Math.min(1, (val - this.mapMin) / range));
        if (this.dataset.polarity === 'negative') {
            if (ratio < 0.25) return '#10b981';
            if (ratio < 0.5) return '#34d399';
            if (ratio < 0.75) return '#f59e0b';
            return '#ef4444';
        }
        if (ratio < 0.25) return '#d1fae5';
        if (ratio < 0.5) return '#6ee7b7';
        if (ratio < 0.75) return '#10b981';
        return '#047857';
    },
    mapFill(code) {
        const point = this.mapData.find((d) => d.code === code);
        return this.mapColor(point ? point.value : undefined);
    },
    enterRegion(r) {
        const point = this.mapData.find((d) => d.code === r.code);
        this.mapHover = { code: r.code, name: r.name, value: point ? point.value : 0, capital: r.capitalCity, wgs84: r.wgs84 };
    },

    /* ---------------- Ranking ---------------- */
    get rankingYears() {
        const set = new Set();
        this.records.forEach((r) => set.add(Number(r.year)));
        return Array.from(set).sort((a, b) => a - b);
    },
    get rankingActiveRecords() {
        const year = Number(this.rankingYear ?? this.latestYear);
        return this.records.filter((r) => {
            if (Number(r.year) !== year) return false;
            if (this.hasCategories && r.category_code && r.category_code !== this.rankingCategory) return false;
            return true;
        });
    },
    get rankingBenchmark() {
        const active = this.rankingActiveRecords;
        const prov = active.find((r) => r.region_code === this.provinceCode);
        if (prov) return Number(prov.value);
        const kab = active.filter((r) => r.region_code !== this.provinceCode);
        if (kab.length === 0) return 0;
        return kab.reduce((s, r) => s + Number(r.value), 0) / kab.length;
    },
    get rankingMax() {
        const kab = this.rankingActiveRecords.filter((r) => r.region_code !== this.provinceCode);
        if (kab.length === 0) return 100;
        const max = Math.max(...kab.map((r) => Number(r.value)), this.rankingBenchmark);
        return max > 0 ? max : 100;
    },
    get rankingMarkerPercent() { return Math.min(100, Math.max(0, (this.rankingBenchmark / this.rankingMax) * 100)); },
    get rankedData() {
        const regionMap = new Map(this.regions.map((r) => [r.code, r.name]));
        const benchmark = this.rankingBenchmark;
        const polarity = this.dataset.polarity;
        let items = this.rankingActiveRecords.filter((r) => r.region_code !== this.provinceCode).map((r) => {
            const value = Number(r.value);
            const diffVal = value - benchmark;
            const diffPct = benchmark !== 0 ? (diffVal / benchmark) * 100 : 0;
            let isSuperior = false;
            if (polarity === 'positive') isSuperior = value >= benchmark;
            else if (polarity === 'negative') isSuperior = value <= benchmark;
            else isSuperior = diffVal >= 0;
            return { ...r, value, regionName: r.region_name || regionMap.get(r.region_code) || `Daerah ${r.region_code}`, diffVal, diffPct, isSuperior };
        });
        const bestFirst = this.rankingSort === 'best_first';
        if (polarity === 'negative') items.sort((a, b) => bestFirst ? a.value - b.value : b.value - a.value);
        else items.sort((a, b) => bestFirst ? b.value - a.value : a.value - b.value);
        return items;
    },
    get rankingSummary() {
        const items = this.rankedData;
        if (items.length === 0) return { best: null, worst: null, superiorCount: 0, disparityAbs: 0, disparityRatio: 1 };
        const best = items[0], worst = items[items.length - 1];
        const values = items.map((d) => d.value);
        const max = Math.max(...values), min = Math.min(...values);
        return { best, worst, superiorCount: items.filter((i) => i.isSuperior).length, disparityAbs: max - min, disparityRatio: min > 0 ? max / min : 1 };
    },
    rankBarWidth(value) { return Math.min(100, Math.max(4, (value / this.rankingMax) * 100)); },
    rankDiffLabel(diffPct) { return `${diffPct >= 0 ? '+' : ''}${Number(diffPct).toFixed(1)}%`; },

    /* ---------------- Table ---------------- */
    get tableData() {
        const regionMap = new Map(this.regions.map((r) => [r.code, r.name]));
        regionMap.set(this.provinceCode, this.provinceName);
        return this.records.map((r) => ({
            ...r,
            region_name: r.region_name || regionMap.get(r.region_code) || `Daerah ${r.region_code}`,
            category_display: r.category_code || (this.hasCategories ? 'Total' : '-'),
            status_display: r.status || 'Final',
        }));
    },
    get tableFilterOptions() {
        const regions = new Map(), years = new Set(), categories = new Set(), statuses = new Set();
        this.tableData.forEach((r) => {
            regions.set(r.region_code, r.region_name);
            years.add(Number(r.year));
            if (r.category_code) categories.add(r.category_code);
            statuses.add(r.status_display);
        });
        return {
            regions: Array.from(regions.entries()).map(([code, name]) => ({ code, name })).sort((a, b) => a.code.localeCompare(b.code)),
            years: Array.from(years).sort((a, b) => b - a),
            categories: Array.from(categories),
            statuses: Array.from(statuses),
        };
    },
    get tableFiltered() {
        const q = this.tableSearch.trim().toLowerCase();
        let rows = this.tableData.filter((r) => {
            if (this.tableRegion !== 'all' && r.region_code !== this.tableRegion) return false;
            if (this.tableYear !== 'all' && Number(r.year) !== Number(this.tableYear)) return false;
            if (this.hasCategories && this.tableCategory !== 'all' && r.category_display !== this.tableCategory) return false;
            if (this.tableStatus !== 'all' && r.status_display !== this.tableStatus) return false;
            if (q) {
                const hay = `${r.region_code} ${r.region_name} ${r.year} ${r.category_display} ${r.value} ${r.status_display}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
        const col = this.tableSortBy;
        const dir = this.tableSortDesc ? -1 : 1;
        rows = [...rows].sort((a, b) => {
            const va = a[col], vb = b[col];
            if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * dir;
            return String(va).localeCompare(String(vb), 'id') * dir;
        });
        return rows;
    },
    get tablePageCount() { return Math.max(1, Math.ceil(this.tableFiltered.length / this.tablePageSize)); },
    get tableSafePage() { return Math.max(1, Math.min(this.tablePage, this.tablePageCount)); },
    get tablePaged() {
        const start = (this.tableSafePage - 1) * this.tablePageSize;
        return this.tableFiltered.slice(start, start + this.tablePageSize);
    },
    get tableAggregates() {
        const rows = this.tableFiltered;
        if (rows.length === 0) return { total: 0, avg: 0, min: 0, max: 0, minRegion: '-', maxRegion: '-' };
        let minRow = rows[0], maxRow = rows[0], sum = 0;
        rows.forEach((r) => {
            const v = Number(r.value);
            sum += v;
            if (v < Number(minRow.value)) minRow = r;
            if (v > Number(maxRow.value)) maxRow = r;
        });
        return { total: rows.length, avg: sum / rows.length, min: Number(minRow.value), max: Number(maxRow.value), minRegion: minRow.region_name, maxRegion: maxRow.region_name };
    },
    get tableIsFiltered() {
        return this.tableRegion !== 'all' || this.tableYear !== 'all' || this.tableCategory !== 'all' || this.tableStatus !== 'all' || this.tableSearch.trim() !== '';
    },
    toggleTableSort(col) {
        if (this.tableSortBy === col) this.tableSortDesc = !this.tableSortDesc;
        else { this.tableSortBy = col; this.tableSortDesc = true; }
        this.tablePage = 1;
    },
    resetTableFilters() {
        this.tableRegion = 'all'; this.tableYear = 'all'; this.tableCategory = 'all'; this.tableStatus = 'all'; this.tableSearch = ''; this.tablePage = 1;
    },
    tableGoPage(p) { this.tablePage = Math.max(1, Math.min(this.tablePageCount, p)); },
    tablePageSizeChange() { this.tablePage = 1; },
    exportTableCSV() {
        const hasCats = this.hasCategories;
        const unitSlug = String(this.dataset.unit || '').replace(/[\s\/]/g, '_').toLowerCase();
        const headers = ['kode_bps', 'nama_wilayah', 'tahun', ...(hasCats ? ['kategori'] : []), `nilai_${unitSlug}`, 'satuan', 'status'];
        const rows = this.tableFiltered.map((r) => [
            `"${r.region_code}"`, `"${r.region_name}"`, r.year,
            ...(hasCats ? [`"${r.category_display}"`] : []),
            r.value, `"${this.dataset.unit}"`, `"${r.status_display}"`,
        ]);
        const csv = [headers.join(','), ...rows.map((r) => r.join(','))].join('\r\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = `${this.dataset.slug}_terfilter_${this.tableFiltered.length}_baris.csv`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    },
    exportTableGeoJSON() {
        const year = this.tableYear !== 'all' ? `&year=${this.tableYear}` : '';
        window.open(`/api/v1/datasets/${this.dataset.slug}/export?format=geojson${year}`, '_blank');
    },
    exportTableXLSX() { window.open(`/api/v1/datasets/${this.dataset.slug}/export?format=xlsx`, '_blank'); },
    exportMatrixXLSX() { window.open(`/api/v1/datasets/${this.dataset.slug}/export?format=xlsx-matrix`, '_blank'); },

    /* ---------------- BPS Matrix Table ---------------- */
    get matrixModel() {
        const decimals = Number.isInteger(this.presentation.decimals) ? this.presentation.decimals : 2;
        const provPos = this.presentation.province_position || 'bottom';
        const regionMap = new Map(this.regions.map((r) => [r.code, r.name]));
        regionMap.set(this.provinceCode, this.provinceName);
        const q = this.matrixSearch.trim().toLowerCase();
        const layout = this.matrixLayout;
        const years = this.availableYears;

        const formatCell = (rec) => {
            if (!rec) return { value: null, display: '-', provisional: false };
            const num = Number(rec.value);
            return {
                value: num,
                display: window.fmtNumber(num, decimals),
                provisional: Boolean(rec.status && rec.status !== 'final'),
            };
        };

        if (layout === 'category_by_year' && this.hasCategories) {
            const cols = years.map((y) => ({ key: String(y), label: String(y) }));
            const lookup = new Map();
            this.records.filter((r) => r.region_code === this.provinceCode || this.regions.length === 0).forEach((r) => {
                const ck = r.category_code || '';
                if (!lookup.has(ck)) lookup.set(ck, new Map());
                lookup.get(ck).set(String(r.year), r);
            });
            let rows = this.categories.map((cat) => {
                const cells = {};
                let latestVal = null;
                cols.forEach((c) => {
                    const rec = lookup.get(cat.code)?.get(c.key) || null;
                    cells[c.key] = formatCell(rec);
                    if (rec) latestVal = Number(rec.value);
                });
                return { key: cat.code, code: cat.code, label: cat.name, isProvince: false, latestVal, cells };
            });
            if (q) rows = rows.filter((r) => `${r.code} ${r.label}`.toLowerCase().includes(q));
            if (this.matrixSort === 'name_asc') rows.sort((a, b) => a.label.localeCompare(b.label, 'id'));
            else if (this.matrixSort === 'latest_desc') rows.sort((a, b) => (b.latestVal ?? -Infinity) - (a.latestVal ?? -Infinity));
            else if (this.matrixSort === 'latest_asc') rows.sort((a, b) => (a.latestVal ?? Infinity) - (b.latestVal ?? Infinity));
            return { rowHeader: 'Kategori / Rincian', columns: cols, rows };
        }

        if (layout === 'region_by_category' && this.hasCategories) {
            const yr = Number(this.matrixYear ?? this.latestYear);
            const cols = this.categories.map((c) => ({ key: c.code, label: `${c.name}` }));
            const lookup = new Map();
            this.records.filter((r) => Number(r.year) === yr).forEach((r) => {
                if (!lookup.has(r.region_code)) lookup.set(r.region_code, new Map());
                lookup.get(r.region_code).set(r.category_code || '', r);
            });
            return this.buildRegionMatrixRows(lookup, cols, regionMap, formatCell, provPos, q);
        }

        // Default: region_by_year
        const cols = years.map((y) => ({ key: String(y), label: String(y) }));
        const lookup = new Map();
        this.currentCategoryRecords.forEach((r) => {
            if (!lookup.has(r.region_code)) lookup.set(r.region_code, new Map());
            lookup.get(r.region_code).set(String(r.year), r);
        });
        return this.buildRegionMatrixRows(lookup, cols, regionMap, formatCell, provPos, q);
    },
    buildRegionMatrixRows(lookup, cols, regionMap, formatCell, provPos, q) {
        const codes = Array.from(lookup.keys());
        const makeRow = (code) => {
            const cells = {};
            let latestVal = null;
            cols.forEach((c) => {
                const rec = lookup.get(code)?.get(c.key) || null;
                cells[c.key] = formatCell(rec);
                if (rec) latestVal = Number(rec.value);
            });
            return {
                key: code,
                code,
                label: regionMap.get(code) || `Wilayah ${code}`,
                isProvince: code === this.provinceCode,
                latestVal,
                cells,
            };
        };
        let provRow = codes.includes(this.provinceCode) ? makeRow(this.provinceCode) : null;
        let kabRows = codes.filter((c) => c !== this.provinceCode).map(makeRow);

        if (this.matrixSort === 'name_asc') kabRows.sort((a, b) => a.label.localeCompare(b.label, 'id'));
        else if (this.matrixSort === 'latest_desc') kabRows.sort((a, b) => (b.latestVal ?? -Infinity) - (a.latestVal ?? -Infinity));
        else if (this.matrixSort === 'latest_asc') kabRows.sort((a, b) => (a.latestVal ?? Infinity) - (b.latestVal ?? Infinity));
        else kabRows.sort((a, b) => a.code.localeCompare(b.code));

        let rows = [...kabRows];
        if (provRow && provPos !== 'hidden') {
            rows = provPos === 'top' ? [provRow, ...rows] : [...rows, provRow];
        }
        if (q) rows = rows.filter((r) => `${r.code} ${r.label}`.toLowerCase().includes(q));
        return { rowHeader: 'Kabupaten / Kota', columns: cols, rows };
    },

    /* ---------------- Infographic ---------------- */
    get infographicTop3() {
        const year = this.latestYear;
        return [...this.records.filter((r) => Number(r.year) === year && r.region_code !== this.provinceCode)].sort((a, b) => b.value - a.value).slice(0, 3);
    },
    get infographicProvValue() {
        const year = this.latestYear;
        const rec = this.records.find((r) => Number(r.year) === year && r.region_code === this.provinceCode);
        return rec ? rec.value : (this.dataset.latestRecord?.value ?? null);
    },
    get infographicDelta() { return Number(this.dataset.deltaYoY || 0); },
    get infographicImprovement() { return this.dataset.polarity === 'negative' ? this.infographicDelta < 0 : this.infographicDelta > 0; },
    async downloadInfographicPNG() {
        const el = document.getElementById('infographicCard');
        if (!el) return;
        try {
            this.isGeneratingImage = true;
            const { toPng } = await import('html-to-image');
            const dataUrl = await toPng(el, { quality: 0.98, pixelRatio: 2.5 });
            const a = document.createElement('a');
            a.download = `Infografis_${this.dataset.slug}_${this.infographicRatio.replace(':', 'x')}.png`;
            a.href = dataUrl;
            a.click();
        } catch (e) {
            console.error('Gagal membuat infografis', e);
            alert('Gagal membuat gambar infografis.');
        } finally { this.isGeneratingImage = false; }
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Directory Catalog & Document Collection                     */
/* ------------------------------------------------------------------ */
Alpine.data('directoryCatalog', () => ({
    items: [],
    search: '',
    category: 'all',
    viewMode: 'grid',
    activeItem: null,
    copied: null,
    init() {
        const cfg = window.__DIRECTORY__ || {};
        this.items = cfg.items || [];
    },
    get categories() { return Array.from(new Set(this.items.map((i) => i.category).filter(Boolean))); },
    get filtered() {
        const q = this.search.trim().toLowerCase();
        return this.items.filter((item) => {
            const hay = `${item.name || ''} ${item.address || ''} ${item.category || ''} ${item.pic_name || ''}`.toLowerCase();
            if (q && !hay.includes(q)) return false;
            if (this.category !== 'all' && item.category !== this.category) return false;
            return true;
        });
    },
    copy(text, id) {
        if (navigator.clipboard) navigator.clipboard.writeText(text);
        this.copied = id;
        setTimeout(() => { if (this.copied === id) this.copied = null; }, 2000);
    },
    exportCSV(slug) {
        const headers = ['No', 'Kode', 'Nama Entitas', 'Kategori', 'Alamat', 'Telepon', 'Email', 'Website'];
        const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
        const rows = this.filtered.map((item, idx) => [idx + 1, esc(item.code), esc(item.name), esc(item.category), esc(item.address), esc(item.phone), esc(item.email), esc(item.website_url)]);
        const csv = [headers.join(','), ...rows.map((r) => r.join(','))].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = `${slug}-direktori.csv`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    },
}));

Alpine.data('documentCollection', () => ({
    resources: [],
    search: '',
    format: 'all',
    preview: null,
    init() {
        const cfg = window.__DOCUMENTS__ || {};
        this.resources = cfg.resources || [];
    },
    get formats() { return Array.from(new Set(this.resources.map((r) => String(r.format || 'PDF').toUpperCase()))); },
    get filtered() {
        const q = this.search.trim().toLowerCase();
        return this.resources.filter((res) => {
            const hay = `${res.title || ''} ${res.document_number || ''} ${res.description || ''}`.toLowerCase();
            if (q && !hay.includes(q)) return false;
            if (this.format !== 'all' && String(res.format || 'PDF').toUpperCase() !== this.format) return false;
            return true;
        });
    },
    formatSize(bytes) {
        if (!bytes) return '350 KB';
        if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        return `${Math.round(bytes / 1024)} KB`;
    },
    downloadAll() {
        if (this.resources[0]) window.open(this.resources[0].file_url, '_blank');
    },
    isPdf(res) { return String(res.mime_type || '').toLowerCase().includes('pdf') || String(res.format || '').toUpperCase() === 'PDF'; },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Analytics Story                                             */
/* ------------------------------------------------------------------ */
Alpine.data('analyticsStory', () => ({
    payload: { indicators: [], excluded: [], regions: [], sections: [], provinceCode: '6100' },
    svgPaths: [],
    palette: ['#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48', '#0891b2'],
    rankingYearsMap: {},
    choroIndex: 0,
    choroYear: null,
    choroHover: null,
    h2hIndex: 0,
    h2hRegionA: '',
    h2hRegionB: '',

    init() {
        const cfg = window.__STORY__ || {};
        this.payload = cfg.payload || this.payload;
        this.svgPaths = cfg.svgPaths || [];

        this.payload.sections.forEach((sec, si) => {
            if (sec.kind === 'ranking-per-indicator') {
                sec.items.forEach((item, ii) => {
                    const years = Array.from(new Set(item.records.map((r) => Number(r.year)))).sort((a, b) => a - b);
                    this.rankingYearsMap[`${si}-${ii}`] = years.length ? years[years.length - 1] : null;
                });
            }
        });

        const choro = this.payload.sections.find((s) => s.kind === 'choropleth');
        if (choro && choro.items && choro.items.length > 0) {
            const years = Object.keys(choro.items[0].byYear || {}).map(Number).sort((a, b) => a - b);
            this.choroYear = years.length ? years[years.length - 1] : null;
        }

        const kabKota = this.payload.regions.filter((r) => r.code !== this.payload.provinceCode);
        this.h2hRegionA = kabKota[0]?.code || '';
        this.h2hRegionB = kabKota[1]?.code || '';

        this.$watch('h2hIndex', () => this.$nextTick(() => this.renderH2HChart()));
        this.$watch('h2hRegionA', () => this.$nextTick(() => this.renderH2HChart()));
        this.$watch('h2hRegionB', () => this.$nextTick(() => this.renderH2HChart()));
        window.addEventListener('resize', () => this.renderAllCharts());

        this.$nextTick(() => this.renderAllCharts());
    },

    regionName(code) {
        return (this.payload.regions.find((r) => r.code === code) || {}).name || code;
    },

    /* ---------------- Trend charts ---------------- */
    buildTrendOption(years, series, unit) {
        return {
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'cross', crossStyle: { color: '#999' } },
                formatter: (params) => {
                    if (!Array.isArray(params) || params.length === 0) return '';
                    let html = `<div style="font-size:12px; font-weight:bold; margin-bottom:4px;">Tahun ${params[0].axisValue}</div>`;
                    params.forEach((item) => {
                        html += `<div style="display:flex; align-items:center; justify-content:space-between; gap:16px; font-size:11px; margin-top:2px;"><span>${item.marker} ${item.seriesName}</span><span style="font-weight:700; font-variant-numeric:tabular-nums;">${window.fmtNumber(item.value, 2)} ${unit}</span></div>`;
                    });
                    return html;
                },
            },
            legend: { data: series.map((s) => s.name), bottom: 0, textStyle: { color: '#475569', fontSize: 11 } },
            grid: { left: '3%', right: '4%', bottom: '14%', top: '8%', containLabel: true },
            xAxis: { type: 'category', data: years.map(String), axisLine: { lineStyle: { color: '#cbd5e1' } }, axisLabel: { color: '#64748b', fontSize: 11 } },
            yAxis: { type: 'value', scale: true, boundaryGap: ['5%', '5%'], name: unit, nameTextStyle: { color: '#64748b', fontSize: 11 }, axisLine: { show: false }, axisTick: { show: false }, splitLine: { lineStyle: { color: '#f1f5f9' } }, axisLabel: { color: '#64748b', fontSize: 11, formatter: (v) => window.fmtNumber(v, 2) } },
            dataZoom: [{ type: 'inside', start: 0, end: 100 }],
            series: series.map((s) => ({ name: s.name, type: 'line', data: s.data, smooth: true, itemStyle: { color: s.color || '#059669' }, lineStyle: { width: 3 }, symbolSize: 6, connectNulls: false })),
        };
    },
    renderAllCharts() {
        this.payload.sections.forEach((sec, si) => {
            if (sec.kind === 'trend-multi') {
                const el = document.getElementById(`story-trend-multi-${si}`);
                if (el) {
                    const series = sec.series.map((s, i) => ({ name: s.name, data: s.data, color: this.palette[i % this.palette.length] }));
                    window.renderChart(el, this.buildTrendOption(sec.years, series, sec.unit));
                }
            } else if (sec.kind === 'trend-per-indicator') {
                sec.items.forEach((item, ii) => {
                    const el = document.getElementById(`story-trend-${si}-${ii}`);
                    if (el) {
                        const series = [{ name: item.indicator.name, data: item.data, color: this.palette[ii % this.palette.length] }];
                        window.renderChart(el, this.buildTrendOption(item.years, series, item.indicator.unit));
                    }
                });
            }
        });
        this.renderH2HChart();
    },

    /* ---------------- Head to head ---------------- */
    get h2hSection() { return this.payload.sections.find((s) => s.kind === 'head-to-head'); },
    get h2hItem() { return this.h2hSection?.items?.[this.h2hIndex] || null; },
    get kabKotaRegions() { return this.payload.regions.filter((r) => r.code !== this.payload.provinceCode); },
    alignPoints(points, years) {
        const byYear = new Map((points || []).map((p) => [p.year, p.value]));
        return years.map((y) => byYear.has(y) ? byYear.get(y) : null);
    },
    renderH2HChart() {
        const item = this.h2hItem;
        const el = document.getElementById('story-h2h-chart');
        if (!item || !el) return;
        const trendsByCode = new Map(item.regionTrends.map((t) => [t.regionCode, t.points]));
        const pointsA = trendsByCode.get(this.h2hRegionA) || [];
        const pointsB = trendsByCode.get(this.h2hRegionB) || [];
        const yearSet = new Set();
        pointsA.forEach((p) => yearSet.add(p.year));
        pointsB.forEach((p) => yearSet.add(p.year));
        const years = Array.from(yearSet).sort((a, b) => a - b);
        const series = [
            { name: this.regionName(this.h2hRegionA), data: this.alignPoints(pointsA, years), color: '#059669' },
            { name: this.regionName(this.h2hRegionB), data: this.alignPoints(pointsB, years), color: '#2563eb' },
        ];
        window.renderChart(el, this.buildTrendOption(years, series, item.indicator.unit));
    },

    /* ---------------- Ranking cards ---------------- */
    rankingItem(si, ii) {
        return this.payload.sections[si]?.items?.[ii] || { records: [], indicator: {} };
    },
    rankingYears(item) {
        return Array.from(new Set(item.records.map((r) => Number(r.year)))).sort((a, b) => a - b);
    },
    rankingYear(si, ii, item) {
        const key = `${si}-${ii}`;
        if (this.rankingYearsMap[key] !== undefined && this.rankingYearsMap[key] !== null) return Number(this.rankingYearsMap[key]);
        const years = this.rankingYears(item);
        return years.length ? years[years.length - 1] : null;
    },
    setRankingYear(si, ii, value) {
        this.rankingYearsMap = { ...this.rankingYearsMap, [`${si}-${ii}`]: Number(value) };
    },
    rankingModel(si, ii, item = null) {
        item = item || this.rankingItem(si, ii);
        const year = this.rankingYear(si, ii, item);
        const active = item.records.filter((r) => Number(r.year) === year);
        if (active.length === 0) return { year, rows: [], best: null, worst: null, benchmark: 0, superiorCount: 0, disparityAbs: 0, disparityRatio: 1 };
        const benchmark = active.reduce((s, r) => s + Number(r.value), 0) / active.length;
        const polarity = item.indicator.polarity;
        let rows = active.map((r) => {
            const value = Number(r.value);
            const diffVal = value - benchmark;
            const diffPct = benchmark !== 0 ? (diffVal / benchmark) * 100 : 0;
            let isSuperior = polarity === 'negative' ? value <= benchmark : (polarity === 'neutral' ? diffVal >= 0 : value >= benchmark);
            return { regionCode: r.regionCode, regionName: this.regionName(r.regionCode), value, diffVal, diffPct, isSuperior };
        });
        if (polarity === 'negative') rows.sort((a, b) => a.value - b.value);
        else rows.sort((a, b) => b.value - a.value);
        const values = rows.map((r) => r.value);
        const max = Math.max(...values), min = Math.min(...values);
        return {
            year, rows, benchmark,
            best: rows[0], worst: rows[rows.length - 1],
            superiorCount: rows.filter((r) => r.isSuperior).length,
            disparityAbs: max - min,
            disparityRatio: min > 0 ? max / min : 1,
        };
    },
    rankingBarWidth(value, model) {
        const max = Math.max(...model.rows.map((r) => r.value), 1);
        return Math.min(100, Math.max(4, (value / max) * 100));
    },
    rankingDiffLabel(diffPct) { return `${diffPct >= 0 ? '+' : ''}${Number(diffPct).toFixed(1)}%`; },

    /* ---------------- Choropleth ---------------- */
    get choroSection() { return this.payload.sections.find((s) => s.kind === 'choropleth'); },
    get choroItem() { return this.choroSection?.items?.[this.choroIndex] || null; },
    get choroYears() {
        const item = this.choroItem;
        if (!item) return [];
        return Object.keys(item.byYear || {}).map(Number).sort((a, b) => a - b);
    },
    setChoroIndex(idx) {
        this.choroIndex = Number(idx);
        this.choroHover = null;
        const years = this.choroYears;
        this.choroYear = years.length ? years[years.length - 1] : null;
    },
    choroData(year) {
        const item = this.choroItem;
        if (!item) return [];
        return (item.byYear || {})[year] || [];
    },
    choroMinMax() {
        const year = this.choroYear;
        const values = this.choroData(year).map((d) => Number(d.value)).filter((v) => !isNaN(v));
        return values.length ? [Math.min(...values), Math.max(...values)] : [0, 100];
    },
    choroFill(code) {
        const point = this.choroData(this.choroYear).find((d) => d.code === code);
        if (!point) return '#e2e8f0';
        const [min, max] = this.choroMinMax();
        const range = (max - min) || 1;
        const ratio = Math.max(0, Math.min(1, (Number(point.value) - min) / range));
        const polarity = this.choroItem?.indicator?.polarity || 'positive';
        if (polarity === 'negative') {
            if (ratio < 0.25) return '#10b981';
            if (ratio < 0.5) return '#34d399';
            if (ratio < 0.75) return '#f59e0b';
            return '#ef4444';
        }
        if (ratio < 0.25) return '#d1fae5';
        if (ratio < 0.5) return '#6ee7b7';
        if (ratio < 0.75) return '#10b981';
        return '#047857';
    },
    enterChoro(r) {
        const point = this.choroData(this.choroYear).find((d) => d.code === r.code);
        this.choroHover = { code: r.code, name: r.name, value: point ? point.value : null, capital: r.capitalCity };
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Admin Console                                               */
/* ------------------------------------------------------------------ */
Alpine.data('adminDatasets', () => ({
    datasets: [],
    topics: [],
    organizations: [],
    officer: null,
    searchQuery: '',
    selectedTopic: 'all',
    selectedOrg: 'all',
    savingId: null,
    notice: null,
    editorOpen: false,
    editorMode: 'create',
    editorSaving: false,
    editingId: null,
    form: {
        title: '',
        slug: '',
        description: '',
        unit: '',
        organization_id: '',
        topic_id: '',
        frequency: 'tahunan',
        polarity: 'positive',
        categoriesText: '',
        presentation: {
            layout: 'region_by_year',
            default_tab: 'table',
            province_position: 'bottom',
            row_sort: 'bps_code',
            decimals: 2,
            footnote: '',
            show_chart: true,
            show_map: true,
            show_ranking: true,
            show_compare: true,
            show_narrative: true,
        },
    },
    init() {
        const cfg = window.__ADMIN_DATASETS__ || {};
        this.datasets = cfg.datasets || [];
        this.topics = cfg.topics || [];
        this.organizations = cfg.organizations || [];
        this.officer = cfg.officer || null;
        if (this.officer?.role === 'admin_opd' && this.officer.organization_slug) {
            const own = String(this.officer.organization_slug).toLowerCase();
            const match = this.organizations.find((o) => {
                const s = String(o.slug || '').toLowerCase();
                return s === own || s.includes(own) || own.includes(s);
            });
            if (match) this.selectedOrg = match.slug;
        }
    },
    defaultPresentation() {
        return {
            layout: 'region_by_year',
            default_tab: 'table',
            province_position: 'bottom',
            row_sort: 'bps_code',
            decimals: 2,
            footnote: '',
            show_chart: true,
            show_map: true,
            show_ranking: true,
            show_compare: true,
            show_narrative: true,
        };
    },
    openCreateModal() {
        this.editorMode = 'create';
        this.editingId = null;
        this.form = {
            title: '',
            slug: '',
            description: '',
            unit: '',
            organization_id: this.organizations[0]?.id || '',
            topic_id: this.topics[0]?.id || '',
            frequency: 'tahunan',
            polarity: 'positive',
            categoriesText: '',
            presentation: this.defaultPresentation(),
        };
        this.editorOpen = true;
    },
    openEditModal(d) {
        this.editorMode = 'edit';
        this.editingId = d.id;
        this.form = {
            title: d.title || '',
            slug: d.slug || '',
            description: d.description || '',
            unit: d.unit || '',
            organization_id: d.organization?.id || '',
            topic_id: d.topic?.id || '',
            frequency: d.frequency || 'tahunan',
            polarity: d.polarity || 'positive',
            categoriesText: '',
            presentation: { ...this.defaultPresentation(), ...(d.presentation || {}) },
        };
        this.editorOpen = true;
    },
    suggestSlug() {
        if (this.editorMode === 'create' && !this.form.slug) {
            this.form.slug = this.form.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        }
    },
    async saveEditor() {
        this.editorSaving = true;
        try {
            const categories = (this.form.categoriesText || '')
                .split(',')
                .map((part) => part.trim())
                .filter(Boolean)
                .map((part) => {
                    const [code, ...rest] = part.split(':');
                    const cleanCode = (code || '').trim().toUpperCase();
                    const cleanName = (rest.join(':') || cleanCode).trim();
                    return { code: cleanCode, name: cleanName };
                })
                .filter((c) => c.code);

            const payload = {
                title: this.form.title,
                slug: this.form.slug,
                description: this.form.description,
                unit: this.form.unit,
                organization_id: this.form.organization_id,
                topic_id: this.form.topic_id,
                frequency: this.form.frequency,
                polarity: this.form.polarity,
                categories,
                presentation_config: this.form.presentation,
            };

            const url = this.editorMode === 'create' ? '/api/v1/admin/datasets' : `/api/v1/admin/datasets/${this.editingId}`;
            const method = this.editorMode === 'create' ? 'POST' : 'PUT';
            const res = await fetch(url, {
                method,
                headers: window.csrfHeaders(),
                body: JSON.stringify(payload),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || json.status !== 'success') {
                this.notice = { ok: false, text: json.message || `Gagal menyimpan (${res.status}).` };
                return;
            }
            this.editorOpen = false;
            this.notice = { ok: true, text: json.message || 'Berhasil disimpan.' };
            if (this.editorMode === 'edit') {
                const target = this.datasets.find((x) => x.id === this.editingId);
                if (target) {
                    target.title = this.form.title;
                    target.description = this.form.description;
                    target.unit = this.form.unit;
                    target.frequency = this.form.frequency;
                    target.polarity = this.form.polarity;
                    target.presentation = { ...this.form.presentation };
                }
            } else {
                setTimeout(() => window.location.reload(), 600);
            }
        } catch (e) {
            this.notice = { ok: false, text: 'Gangguan koneksi saat menyimpan pengaturan tabel.' };
        } finally {
            this.editorSaving = false;
        }
    },
    get filtered() {
        const q = this.searchQuery.trim().toLowerCase();
        return this.datasets.filter((d) => {
            if (q) {
                const hay = `${d.title} ${d.description || ''} ${d.organization?.name || ''} ${d.slug}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            if (this.selectedTopic !== 'all' && d.topic?.slug !== this.selectedTopic) return false;
            if (this.selectedOrg !== 'all' && d.organization?.slug !== this.selectedOrg) return false;
            return true;
        });
    },
    get featuredTotal() { return this.datasets.filter((d) => d.is_featured).length; },
    async toggleFeatured(d) {
        const nextVal = !d.is_featured;
        this.savingId = d.id;
        try {
            const res = await fetch('/api/v1/datasets/featured', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({ id: d.id, slug: d.slug, is_featured: nextVal }),
            });
            const json = await res.json().catch(() => ({}));
            if (res.ok && json.status === 'success') {
                d.is_featured = nextVal;
                this.notice = { ok: true, text: `Status dataset '${d.title}' berhasil disimpan menjadi: ${nextVal ? '⭐ Unggulan Beranda' : 'Biasa (Bukan Unggulan)'}. Perubahan langsung aktif di Beranda.` };
            } else {
                this.notice = { ok: false, text: `Gagal menyimpan status (${json.message || res.status}).` };
            }
        } catch (e) {
            this.notice = { ok: false, text: 'Gangguan koneksi saat menyimpan status unggulan.' };
        } finally { this.savingId = null; }
    },
}));

Alpine.data('adminTopics', () => ({
    topics: [],
    showForm: false,
    name: '',
    slug: '',
    description: '',
    saving: false,
    notice: null,
    init() {
        const cfg = window.__ADMIN_TOPICS__ || {};
        this.topics = cfg.topics || [];
    },
    suggestSlug() {
        if (!this.slug) this.slug = this.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    },
    async submit() {
        if (!this.name.trim()) return;
        this.saving = true;
        const finalSlug = this.slug.trim() || this.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        try {
            const res = await fetch('/api/v1/topics', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({ name: this.name.trim(), slug: finalSlug, description: this.description.trim() }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || json.status !== 'success') {
                this.notice = { ok: false, text: json.message || 'Gagal membuat topik.' };
                return;
            }
            this.topics.push({ ...json.data, datasetCount: 0 });
            this.notice = { ok: true, text: `Topik "${json.data.name}" berhasil dibuat dan tersimpan.` };
            this.name = ''; this.slug = ''; this.description = ''; this.showForm = false;
        } catch (e) {
            this.notice = { ok: false, text: 'Gangguan jaringan saat membuat topik.' };
        } finally { this.saving = false; }
    },
    iconFor(t) {
        const s = String(t.slug || t.icon || '').toLowerCase();
        if (s.includes('fish') || s.includes('pangan') || s.includes('ikan') || s.includes('laut') || s.includes('perikanan')) return 'fish';
        if (s.includes('activity') || s.includes('kesehatan') || s.includes('stunting') || s.includes('gizi')) return 'activity';
        if (s.includes('trending') || s.includes('sosial') || s.includes('ekonomi') || s.includes('kemiskinan')) return 'trending-up';
        if (s.includes('graduation') || s.includes('pendidikan') || s.includes('sekolah')) return 'graduation-cap';
        if (s.includes('map') || s.includes('infra') || s.includes('jalan') || s.includes('jembatan')) return 'map-pin';
        if (s.includes('trees') || s.includes('lingkungan') || s.includes('hutan')) return 'trees';
        return 'folder-tree';
    },
    bgFor(t) {
        const s = String(t.slug || t.icon || '').toLowerCase();
        if (s.includes('fish') || s.includes('pangan') || s.includes('ikan') || s.includes('perikanan')) return 'bg-emerald-50 border-emerald-100 text-emerald-700';
        if (s.includes('activity') || s.includes('kesehatan')) return 'bg-rose-50 border-rose-100 text-rose-700';
        if (s.includes('trending') || s.includes('sosial') || s.includes('ekonomi')) return 'bg-blue-50 border-blue-100 text-blue-700';
        if (s.includes('graduation') || s.includes('pendidikan')) return 'bg-amber-50 border-amber-100 text-amber-700';
        if (s.includes('map') || s.includes('infra')) return 'bg-indigo-50 border-indigo-100 text-indigo-700';
        if (s.includes('trees') || s.includes('lingkungan')) return 'bg-teal-50 border-teal-100 text-teal-700';
        return 'bg-slate-50 border-slate-100 text-slate-700';
    },
}));

Alpine.data('adminIngestion', () => ({
    datasets: [],
    regions: [],
    officer: null,
    datasetSearch: '',
    onlyOwnOrg: false,
    selectedDatasetId: '',
    inputMode: 'grid',
    gridYear: new Date().getFullYear(),
    gridCategory: '',
    gridStatus: 'provisional',
    gridRows: [],
    gridLoading: false,
    fileName: null,
    isParsing: false,
    parsedRows: [],
    isSubmitting: false,
    submitResult: null,

    init() {
        const cfg = window.__ADMIN_INGESTION__ || {};
        this.datasets = cfg.datasets || [];
        this.regions = cfg.regions || [];
        this.officer = cfg.officer || null;
        this.onlyOwnOrg = this.officer?.role === 'admin_opd';
        const preselect = cfg.preselect || '';
        const foundPre = preselect ? this.datasets.find((d) => d.slug === preselect || d.id === preselect) : null;
        if (foundPre) {
            this.onlyOwnOrg = false;
            this.selectedDatasetId = foundPre.id;
        } else {
            this.selectedDatasetId = this.filteredDatasets[0]?.id || this.datasets[0]?.id || '';
        }
        this.syncGridDefaults();
        this.loadGridRecords();

        this.$watch('selectedDatasetId', () => {
            this.submitResult = null;
            this.parsedRows = [];
            this.fileName = null;
            this.syncGridDefaults();
            this.loadGridRecords();
        });
        this.$watch('onlyOwnOrg', () => {
            const list = this.filteredDatasets;
            if (list.length > 0 && !list.some((d) => d.id === this.selectedDatasetId)) {
                this.selectedDatasetId = list[0].id;
            }
        });
    },
    get filteredDatasets() {
        const q = this.datasetSearch.trim().toLowerCase();
        const own = String(this.officer?.organization_slug || '').toLowerCase();
        return this.datasets.filter((d) => {
            if (this.onlyOwnOrg && own) {
                const s = String(d.organization?.slug || '').toLowerCase();
                if (!(s === own || s.includes(own) || own.includes(s))) return false;
            }
            if (q) {
                const hay = `${d.title} ${d.slug} ${d.organization?.name || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    },
    get selectedDataset() {
        return this.datasets.find((d) => d.id === this.selectedDatasetId || d.slug === this.selectedDatasetId) || this.filteredDatasets[0] || this.datasets[0] || null;
    },
    syncGridDefaults() {
        const cats = this.selectedDataset?.categories || [];
        this.gridCategory = cats.length > 0 ? cats[0].code : '';
        this.gridRows = this.regions.map((r) => ({ code: r.code, name: r.name, value: '' }));
    },
    async loadGridRecords() {
        const ds = this.selectedDataset;
        if (!ds) return;
        this.gridLoading = true;
        try {
            const params = new URLSearchParams({ year: String(this.gridYear) });
            if (this.gridCategory) params.set('category_code', this.gridCategory);
            const res = await fetch(`/api/v1/admin/datasets/${ds.id}/records?${params.toString()}`, { headers: { Accept: 'application/json' } });
            const json = await res.json().catch(() => null);
            const byRegion = new Map();
            if (res.ok && Array.isArray(json?.data)) {
                json.data.forEach((r) => byRegion.set(String(r.region_code), r));
            }
            this.gridRows = this.regions.map((r) => {
                const existing = byRegion.get(String(r.code));
                return { code: r.code, name: r.name, value: existing !== undefined ? String(existing.value) : '' };
            });
        } catch (e) { /* biarkan kosong */ } finally {
            this.gridLoading = false;
        }
    },
    normalizeNum(raw) {
        const s = String(raw ?? '').trim();
        if (s === '') return null;
        let normalized = s;
        if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(s)) normalized = s.replace(/\./g, '').replace(',', '.');
        else if (/^-?\d+,\d+$/.test(s)) normalized = s.replace(',', '.');
        const num = Number(normalized);
        return Number.isFinite(num) ? num : null;
    },
    get gridFilledCount() {
        return this.gridRows.filter((r) => this.normalizeNum(r.value) !== null).length;
    },
    async commitGrid() {
        const ds = this.selectedDataset;
        if (!ds) return;
        const records = [];
        for (const r of this.gridRows) {
            if (String(r.value ?? '').trim() === '') continue;
            const num = this.normalizeNum(r.value);
            if (num === null) {
                this.submitResult = { success: false, message: `Nilai pada wilayah ${r.name} (${r.code}) bukan angka yang valid.` };
                return;
            }
            records.push({
                region_code: r.code,
                year: Number(this.gridYear),
                category_code: this.gridCategory || null,
                value: num,
                status: this.gridStatus,
            });
        }
        if (records.length === 0) return;
        this.isSubmitting = true;
        this.submitResult = null;
        try {
            const res = await fetch('/api/v1/ingestion', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({
                    dataset_id: ds.id,
                    filename: `grid_input_${ds.slug}_${this.gridYear}.xlsx`,
                    records,
                }),
            });
            const json = await res.json().catch(() => null);
            if (!res.ok || json?.status !== 'success' || json?.persisted !== true) {
                const firstError = json?.summary?.errors?.[0];
                this.submitResult = { success: false, message: [json?.message, firstError].filter(Boolean).join(' ') || `Gagal menyimpan data grid (HTTP ${res.status}).` };
                return;
            }
            const inserted = json.summary?.inserted_rows ?? 0;
            const updated = json.summary?.updated_rows ?? 0;
            this.submitResult = { success: true, message: `Berhasil! ${inserted} baris baru dan ${updated} baris diperbarui untuk tahun ${this.gridYear} oleh ${this.officer?.name || 'pengelola'}.` };
        } catch (e) {
            this.submitResult = { success: false, message: 'Gangguan koneksi saat menyimpan data grid.' };
        } finally {
            this.isSubmitting = false;
        }
    },
    downloadExcelTemplate() {
        const ds = this.selectedDataset;
        if (!ds) return;
        window.open(`/api/v1/admin/datasets/${ds.id}/template?year=${this.gridYear}`, '_blank');
    },
    get isAllowed() {
        if (!this.officer || !this.selectedDataset) return false;
        const orgSlug = String(this.selectedDataset.organization?.slug || '').toLowerCase();
        if (!orgSlug) return false;
        const role = this.officer.role;
        if (role === 'walidata_diskominfo' || role === 'superadmin') return true;
        if (role === 'koordinator_bapperida') return orgSlug.includes('bapperida') || orgSlug.includes('bappeda') || orgSlug.includes('perencanaan');
        if (role === 'admin_opd') {
            const own = String(this.officer.organization_slug || '').toLowerCase();
            return own === orgSlug || orgSlug.includes(own) || own.includes(orgSlug);
        }
        return false;
    },
    get validCount() { return this.parsedRows.filter((r) => r.isValid).length; },
    get invalidCount() { return this.parsedRows.length - this.validCount; },
    csvEscape(value) {
        const s = String(value ?? '');
        return /[",\r\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
    },
    downloadTemplate() {
        const ds = this.selectedDataset;
        if (!ds) return;
        const year = new Date().getFullYear();
        const cats = (ds.categories || []).map((c) => String(c.code).toUpperCase()).filter(Boolean);
        const lines = [['region_code', 'region_name', 'year', 'category_code', 'value', 'status'].join(',')];
        this.regions.forEach((region) => {
            if (cats.length > 0) {
                cats.forEach((cat) => lines.push([this.csvEscape(region.code), this.csvEscape(region.name), year, this.csvEscape(cat), '', 'provisional'].join(',')));
            } else {
                lines.push([this.csvEscape(region.code), this.csvEscape(region.name), year, '', '', 'provisional'].join(','));
            }
        });
        const blob = new Blob(['\uFEFF' + lines.join('\r\n') + '\r\n'], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = `template_ingestion_${ds.slug}_${year}.csv`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
    },
    parseCsv(text) {
        const input = String(text || '').replace(/^\uFEFF/, '');
        const records = []; const errors = [];
        let field = '', row = [], inQuotes = false, line = 1, recordLine = 1;
        const endField = () => { row.push(field); field = ''; };
        const endRecord = () => {
            endField();
            if (!(row.length === 1 && row[0].trim() === '')) records.push({ line: recordLine, values: row });
            row = [];
        };
        for (let i = 0; i < input.length;) {
            const ch = input[i];
            if (inQuotes) {
                if (ch === '"') {
                    if (input[i + 1] === '"') { field += '"'; i += 2; continue; }
                    inQuotes = false; i++; continue;
                }
                if (ch === '\n') line++;
                field += ch; i++; continue;
            }
            if (ch === '"' && field.length === 0) { inQuotes = true; i++; continue; }
            if (ch === ',') { endField(); i++; continue; }
            if (ch === '\r' || ch === '\n') {
                if (ch === '\r' && input[i + 1] === '\n') i++;
                endRecord(); i++; line++; recordLine = line; continue;
            }
            field += ch; i++;
        }
        if (inQuotes) errors.push(`Baris ${recordLine}: tanda kutip ganda tidak ditutup.`);
        else if (field.length > 0 || row.length > 0) endRecord();
        return { records, errors };
    },
    buildRowsFromCsv(text) {
        const ds = this.selectedDataset;
        const parsed = this.parseCsv(text);
        if (parsed.errors.length > 0) return { ok: false, message: parsed.errors[0] };
        if (parsed.records.length === 0) return { ok: false, message: 'File CSV tidak berisi baris data.' };
        const aliases = { region_code: 'region_code', kode_bps: 'region_code', kode_wilayah: 'region_code', region_name: 'region_name', nama_wilayah: 'region_name', year: 'year', tahun: 'year', category_code: 'category_code', kategori: 'category_code', category: 'category_code', value: 'value', nilai: 'value', status: 'status', status_data: 'status' };
        const allowed = new Set(['region_code', 'region_name', 'year', 'category_code', 'value', 'status']);
        const header = parsed.records[0];
        const idx = {}; const unknown = []; const dup = [];
        header.values.forEach((raw, i) => {
            const key = String(raw).trim().toLowerCase().replace(/\s+/g, '_');
            const canonical = aliases[key];
            if (!canonical) { unknown.push(String(raw).trim() || `(kolom ${i + 1})`); return; }
            if (idx[canonical] !== undefined) { dup.push(canonical); return; }
            idx[canonical] = i;
        });
        if (unknown.length > 0) return { ok: false, message: `Kolom tidak dikenali: ${unknown.join(', ')}. Gunakan header: ${Array.from(allowed).join(', ')}.` };
        if (dup.length > 0) return { ok: false, message: `Kolom duplikat: ${dup.join(', ')}.` };
        const missing = ['region_code', 'year', 'value'].filter((h) => idx[h] === undefined);
        if (missing.length > 0) return { ok: false, message: `Kolom wajib tidak ditemukan: ${missing.join(', ')}.` };
        const dataRows = parsed.records.slice(1);
        if (dataRows.length === 0) return { ok: false, message: 'File CSV hanya berisi header.' };

        const validRegions = new Set(this.regions.map((r) => r.code));
        const regionNames = new Map(this.regions.map((r) => [r.code, r.name]));
        const validCats = new Set((ds?.categories || []).map((c) => String(c.code).trim().toUpperCase()));
        const categoryRequired = validCats.size > 0;
        const rows = dataRows.map((rec) => {
            const val = (h) => { const i = idx[h]; return i === undefined ? '' : String(rec.values[i] ?? '').trim(); };
            const raw = { region_code: val('region_code'), region_name: val('region_name'), year: val('year'), category_code: val('category_code'), value: val('value'), status: val('status') };
            let error = null;
            if (rec.values.length !== header.values.length) error = `Baris ${rec.line}: jumlah kolom ${rec.values.length}, seharusnya ${header.values.length}.`;
            const yearNum = Number(raw.year); const valNum = Number(raw.value);
            const status = (raw.status || 'provisional').toLowerCase();
            const catCode = raw.category_code ? raw.category_code.toUpperCase() : '';
            if (!error) {
                if (!raw.region_code) error = `Baris ${rec.line}: region_code wajib diisi.`;
                else if (!validRegions.has(raw.region_code)) error = `Baris ${rec.line}: kode wilayah '${raw.region_code}' tidak terdaftar di master BPS.`;
                else if (!Number.isInteger(yearNum) || yearNum < 2010 || yearNum > 2035) error = `Baris ${rec.line}: tahun '${raw.year}' tidak valid (rentang 2010-2035).`;
                else if (raw.value === '' || !Number.isFinite(valNum)) error = `Baris ${rec.line}: nilai '${raw.value}' bukan angka yang valid.`;
                else if (!['final', 'provisional', 'estimasi'].includes(status)) error = `Baris ${rec.line}: status '${raw.status}' tidak valid (final|provisional|estimasi).`;
                else if (categoryRequired && !catCode) error = `Baris ${rec.line}: kode kategori wajib diisi untuk dataset ini.`;
                else if (catCode && categoryRequired && !validCats.has(catCode)) error = `Baris ${rec.line}: kode kategori '${catCode}' tidak terdaftar pada dataset ini.`;
                else if (catCode && !categoryRequired) error = `Baris ${rec.line}: dataset ini tidak memiliki kategori; category_code harus kosong.`;
            }
            return {
                line: rec.line,
                region_code: raw.region_code,
                region_name: raw.region_name || regionNames.get(raw.region_code) || 'Wilayah Kalbar',
                year: Number.isFinite(yearNum) ? yearNum : 0,
                category: error ? catCode : catCode,
                value: Number.isFinite(valNum) ? valNum : 0,
                status: status || 'provisional',
                isValid: !error,
                errors: error ? [error] : [],
            };
        });
        return { ok: true, rows };
    },
    async onFileUpload(event) {
        const file = event.target.files?.[0];
        const ds = this.selectedDataset;
        if (!file || !ds) return;
        this.fileName = file.name;
        this.submitResult = null;
        this.parsedRows = [];
        this.isParsing = true;
        try {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('dataset_id', ds.id);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/api/v1/admin/ingestion/parse-file', {
                method: 'POST',
                headers: { Accept: 'application/json', ...(token ? { 'X-CSRF-TOKEN': token } : {}) },
                body: fd,
            });
            const json = await res.json().catch(() => null);
            if (!res.ok || json?.status !== 'success') {
                this.submitResult = { success: false, message: json?.message || `Gagal membaca berkas (HTTP ${res.status}).` };
                return;
            }
            this.parsedRows = json.rows || [];
        } catch (e) {
            this.submitResult = { success: false, message: 'Gangguan koneksi saat membaca berkas Excel/CSV.' };
        } finally {
            this.isParsing = false;
        }
    },
    async commit() {
        const ds = this.selectedDataset;
        if (!ds) return;
        this.isSubmitting = true;
        this.submitResult = null;
        try {
            const valid = this.parsedRows.filter((r) => r.isValid);
            const res = await fetch('/api/v1/ingestion', {
                method: 'POST',
                headers: window.csrfHeaders(),
                body: JSON.stringify({
                    dataset_id: ds.id,
                    filename: this.fileName || 'upload_data.csv',
                    records: valid.map((r) => ({ region_code: r.region_code, year: r.year, category_code: r.category, value: r.value, status: r.status })),
                }),
            });
            const json = await res.json().catch(() => null);
            if (!res.ok || json?.status !== 'success' || json?.persisted !== true) {
                const firstError = json?.summary?.errors?.[0];
                this.submitResult = { success: false, message: [json?.message, firstError].filter(Boolean).join(' ') || `Gagal memproses ingestion data (HTTP ${res.status}).` };
                return;
            }
            const inserted = json.summary?.inserted_rows ?? 0;
            const updated = json.summary?.updated_rows ?? 0;
            const invalid = json.summary?.invalid_rows ?? 0;
            this.submitResult = { success: true, message: `${inserted} baris baru dan ${updated} baris diperbarui oleh ${this.officer?.name || 'pengelola'}${invalid > 0 ? `; ${invalid} baris ditolak dan tidak disimpan.` : '.'}` };
        } catch (e) {
            this.submitResult = { success: false, message: 'Terjadi gangguan jaringan atau server saat melakukan ingestion.' };
        } finally { this.isSubmitting = false; }
    },
}));

/* ------------------------------------------------------------------ */
/* Alpine: Cross-Indicator Explorer                                    */
/* ------------------------------------------------------------------ */
Alpine.data('crossExplorer', () => ({
    indicators: [],
    regions: [],
    provinceCode: '6100',
    slugX: '',
    slugY: '',
    selectedYear: null,

    init() {
        const cfg = window.__EXPLORER__ || {};
        this.indicators = cfg.indicators || [];
        this.regions = cfg.regions || [];
        this.provinceCode = cfg.provinceCode || '6100';
        const params = new URLSearchParams(window.location.search);
        const qx = params.get('x');
        const qy = params.get('y');
        this.slugX = this.indicators.some((i) => i.slug === qx) ? qx : (this.indicators[0]?.slug || '');
        this.slugY = this.indicators.some((i) => i.slug === qy) ? qy : (this.indicators[1]?.slug || this.indicators[0]?.slug || '');
        this.selectedYear = this.sharedYears[this.sharedYears.length - 1] || null;

        this.$watch('slugX', () => this.onSelectionChange());
        this.$watch('slugY', () => this.onSelectionChange());
        this.$watch('selectedYear', () => this.$nextTick(() => this.renderCharts()));
        window.addEventListener('resize', () => this.renderCharts());
        this.$nextTick(() => this.renderCharts());
    },
    onSelectionChange() {
        const years = this.sharedYears;
        if (!years.includes(Number(this.selectedYear))) {
            this.selectedYear = years.length ? years[years.length - 1] : null;
        }
        this.$nextTick(() => this.renderCharts());
    },
    get indX() { return this.indicators.find((i) => i.slug === this.slugX) || null; },
    get indY() { return this.indicators.find((i) => i.slug === this.slugY) || null; },
    get sharedYears() {
        if (!this.indX || !this.indY) return [];
        const setY = new Set((this.indY.years || []).map(Number));
        return (this.indX.years || []).map(Number).filter((yr) => setY.has(yr)).sort((a, b) => a - b);
    },
    get pairedRegions() {
        if (!this.indX || !this.indY || !this.selectedYear) return [];
        const yr = String(this.selectedYear);
        const mapX = this.indX.series?.[yr] || {};
        const mapY = this.indY.series?.[yr] || {};
        const rows = [];
        this.regions.forEach((r) => {
            if (r.code === this.provinceCode) return;
            const vx = mapX[r.code];
            const vy = mapY[r.code];
            if (vx !== undefined && vx !== null && vy !== undefined && vy !== null) {
                rows.push({ code: r.code, name: r.name, x: Number(vx), y: Number(vy) });
            }
        });
        return rows;
    },
    get pearsonR() {
        const pts = this.pairedRegions;
        if (pts.length < 3) return null;
        const n = pts.length;
        const meanX = pts.reduce((s, p) => s + p.x, 0) / n;
        const meanY = pts.reduce((s, p) => s + p.y, 0) / n;
        let num = 0, denX = 0, denY = 0;
        pts.forEach((p) => {
            const dx = p.x - meanX;
            const dy = p.y - meanY;
            num += dx * dy;
            denX += dx * dx;
            denY += dy * dy;
        });
        const denom = Math.sqrt(denX * denY);
        return denom > 0 ? num / denom : null;
    },
    get pearsonLabel() {
        const r = this.pearsonR;
        if (r === null) return 'Data belum cukup (min. 3 wilayah)';
        const abs = Math.abs(r);
        const dir = r >= 0 ? 'positif (searah)' : 'negatif (berlawanan)';
        if (abs >= 0.7) return `Korelasi kuat ${dir}`;
        if (abs >= 0.4) return `Korelasi sedang ${dir}`;
        if (abs >= 0.2) return `Korelasi lemah ${dir}`;
        return 'Hampir tidak berkorelasi linier';
    },
    renderCharts() {
        this.renderScatter();
        this.renderDualTrend();
    },
    renderScatter() {
        const el = document.getElementById('explorerScatterChart');
        if (!el || this.pairedRegions.length === 0) return;
        const ux = this.indX?.unit || '';
        const uy = this.indY?.unit || '';
        window.renderChart(el, {
            tooltip: {
                trigger: 'item',
                formatter: (p) => {
                    const d = p.data;
                    return `<div style="font-size:12px;font-weight:700;margin-bottom:4px;">${window.escapeHtml(d.name)}</div>` +
                        `<div style="font-size:11px;">${window.escapeHtml(this.indX?.title)}: <strong>${window.fmtNumber(d.value[0], 2)} ${window.escapeHtml(ux)}</strong></div>` +
                        `<div style="font-size:11px;">${window.escapeHtml(this.indY?.title)}: <strong>${window.fmtNumber(d.value[1], 2)} ${window.escapeHtml(uy)}</strong></div>`;
                },
            },
            grid: { left: '6%', right: '8%', top: '10%', bottom: '12%', containLabel: true },
            xAxis: { type: 'value', scale: true, name: `${this.indX?.title || 'X'} (${ux})`, nameLocation: 'middle', nameGap: 28, nameTextStyle: { color: '#065f46', fontSize: 11, fontWeight: 'bold' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
            yAxis: { type: 'value', scale: true, name: `${this.indY?.title || 'Y'} (${uy})`, nameTextStyle: { color: '#1e40af', fontSize: 11, fontWeight: 'bold' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
            series: [{
                type: 'scatter',
                symbolSize: 14,
                itemStyle: { color: '#059669', borderColor: '#ffffff', borderWidth: 2, shadowBlur: 6, shadowColor: 'rgba(5,150,105,0.25)' },
                label: { show: true, position: 'top', fontSize: 10, color: '#334155', formatter: (p) => p.data.shortName },
                data: this.pairedRegions.map((r) => ({
                    name: r.name,
                    shortName: r.name.replace(/^Kab\.\s+|^Kota\s+/i, ''),
                    value: [r.x, r.y],
                })),
            }],
        });
    },
    renderDualTrend() {
        const el = document.getElementById('explorerDualTrendChart');
        if (!el || !this.indX || !this.indY) return;
        const yearsSet = new Set([...(this.indX.years || []), ...(this.indY.years || [])].map(Number));
        const years = Array.from(yearsSet).sort((a, b) => a - b);
        const getVal = (ind, yr) => {
            const byReg = ind.series?.[String(yr)] || {};
            if (byReg[this.provinceCode] !== undefined) return Number(byReg[this.provinceCode]);
            const vals = Object.values(byReg).map(Number).filter((v) => !isNaN(v));
            return vals.length ? vals.reduce((a, b) => a + b, 0) / vals.length : null;
        };
        window.renderChart(el, {
            tooltip: { trigger: 'axis' },
            legend: { bottom: 0, textStyle: { fontSize: 11, color: '#475569' } },
            grid: { left: '5%', right: '5%', top: '12%', bottom: '15%', containLabel: true },
            xAxis: { type: 'category', data: years.map(String) },
            yAxis: [
                { type: 'value', scale: true, name: this.indX.unit, nameTextStyle: { color: '#059669', fontSize: 11 }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
                { type: 'value', scale: true, name: this.indY.unit, nameTextStyle: { color: '#2563eb', fontSize: 11 }, splitLine: { show: false } },
            ],
            series: [
                { name: this.indX.title, type: 'line', yAxisIndex: 0, smooth: true, itemStyle: { color: '#059669' }, lineStyle: { width: 3 }, data: years.map((yr) => getVal(this.indX, yr)) },
                { name: this.indY.title, type: 'line', yAxisIndex: 1, smooth: true, itemStyle: { color: '#2563eb' }, lineStyle: { width: 3 }, data: years.map((yr) => getVal(this.indY, yr)) },
            ],
        });
    },
    downloadPng(elId, suffix) {
        const chart = window.getChartInstance(document.getElementById(elId));
        if (!chart) return;
        const a = document.createElement('a');
        a.href = chart.getDataURL({ type: 'png', pixelRatio: 2, backgroundColor: '#ffffff' });
        a.download = `eksplorasi_${this.slugX}_vs_${this.slugY}_${suffix}.png`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
    },
}));

/* Auto refresh ikon setelah render Alpine / perubahan DOM */
document.addEventListener('alpine:initialized', () => window.refreshIcons());
let iconTimer = null;
const iconObserver = new MutationObserver(() => {
    clearTimeout(iconTimer);
    iconTimer = setTimeout(() => window.refreshIcons(), 40);
});

Alpine.start();

window.refreshIcons();
iconObserver.observe(document.body, { childList: true, subtree: true });
