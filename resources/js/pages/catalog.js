const Alpine = window.Alpine;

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
