const Alpine = window.Alpine;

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
