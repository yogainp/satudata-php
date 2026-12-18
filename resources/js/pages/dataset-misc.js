const Alpine = window.Alpine;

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
