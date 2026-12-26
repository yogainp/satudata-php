const Alpine = window.Alpine;

/* ------------------------------------------------------------------ */
Alpine.data('adminDatasets', () => ({
    datasets: [],
    topics: [],
    organizations: [],
    officer: null,
    searchQuery: '',
    selectedTopic: 'all',
    selectedOrg: 'all',
    page: 1,
    perPage: 25,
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
        this.topics = cfg.topics || [];
        this.organizations = cfg.organizations || [];
        this.officer = cfg.officer || null;
        const orgById = Object.fromEntries(this.organizations.map((o) => [String(o.id), o]));
        const topicById = Object.fromEntries(this.topics.map((t) => [String(t.id), t]));
        this.datasets = (cfg.datasets || []).map((d) => ({
            ...d,
            organization: d.organization || orgById[String(d.org_id || '')] || { id: '', name: '-', slug: '-' },
            topic: d.topic || topicById[String(d.topic_id || '')] || { id: '', name: '-', slug: '-' },
        }));
        this.$watch('searchQuery', () => { this.page = 1; });
        this.$watch('selectedTopic', () => { this.page = 1; });
        this.$watch('selectedOrg', () => { this.page = 1; });
        if (this.officer?.role === 'admin_opd' && this.officer.organization_slug) {
            const own = String(this.officer.organization_slug).toLowerCase();
            if (own !== 'all' && own !== '*') {
                const match = this.organizations.find((o) => {
                    const s = String(o.slug || '').toLowerCase();
                    return s === own || s.includes(own) || own.includes(s);
                });
                if (match) this.selectedOrg = match.slug;
            }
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
    get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
    get safePage() { return Math.max(1, Math.min(this.page, this.totalPages)); },
    get paginated() {
        const start = (this.safePage - 1) * this.perPage;
        return this.filtered.slice(start, start + this.perPage);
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
        const ownSlug = String(this.officer?.organization_slug || '').toLowerCase();
        this.onlyOwnOrg = this.officer?.role === 'admin_opd' && ownSlug !== '' && ownSlug !== 'all' && ownSlug !== '*';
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
            if (this.onlyOwnOrg && own && own !== 'all' && own !== '*') {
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
            if (own === 'all' || own === '*') return true;
            return own !== '' && (own === orgSlug || orgSlug.includes(own) || own.includes(orgSlug));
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
