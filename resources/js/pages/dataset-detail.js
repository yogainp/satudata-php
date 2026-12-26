const Alpine = window.Alpine;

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
        this.regions = cfg.regions || [];
        const regionNameMap = Object.fromEntries(this.regions.map((r) => [String(r.code), r.name]));
        const rawDataset = cfg.dataset || this.dataset;
        if (Array.isArray(rawDataset.compact_records) && !Array.isArray(rawDataset.records)) {
            rawDataset.records = rawDataset.compact_records.map((r, idx) => ({
                id: String(idx),
                region_code: String(r[0]),
                region_name: regionNameMap[String(r[0])] || String(r[0]),
                year: Number(r[1]),
                value: Number(r[2]),
                category_code: r[3] ?? null,
                status: r[4] || 'final',
                period_label: r[5] || String(r[1]),
                note: r[6] ?? null,
            }));
            delete rawDataset.compact_records;
        }
        this.dataset = rawDataset;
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
                confine: true,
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
            legend: { type: 'scroll', data: series.map((s) => s.name), bottom: 0, textStyle: { color: '#475569', fontSize: 11, fontFamily: "'Plus Jakarta Sans', system-ui, sans-serif" } },
            grid: { left: '3%', right: '4%', bottom: '14%', top: '8%', outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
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
                trigger: 'axis', confine: true, axisPointer: { type: 'shadow' },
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
            legend: { type: 'scroll', top: 0, textStyle: { color: '#475569', fontSize: 11 } },
            grid: { left: '3%', right: '4%', bottom: '10%', top: '16%', outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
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
