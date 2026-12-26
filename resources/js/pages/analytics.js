const Alpine = window.Alpine;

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
                confine: true,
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
            legend: { type: 'scroll', data: series.map((s) => s.name), bottom: 0, textStyle: { color: '#475569', fontSize: 11 } },
            grid: { left: '3%', right: '4%', bottom: '14%', top: '8%', outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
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
                confine: true,
                formatter: (p) => {
                    const d = p.data;
                    return `<div style="font-size:12px;font-weight:700;margin-bottom:4px;">${window.escapeHtml(d.name)}</div>` +
                        `<div style="font-size:11px;">${window.escapeHtml(this.indX?.title)}: <strong>${window.fmtNumber(d.value[0], 2)} ${window.escapeHtml(ux)}</strong></div>` +
                        `<div style="font-size:11px;">${window.escapeHtml(this.indY?.title)}: <strong>${window.fmtNumber(d.value[1], 2)} ${window.escapeHtml(uy)}</strong></div>`;
                },
            },
            grid: { left: '6%', right: '8%', top: '10%', bottom: '12%', outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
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
            tooltip: { trigger: 'axis', confine: true },
            legend: { type: 'scroll', bottom: 0, textStyle: { fontSize: 11, color: '#475569' } },
            grid: { left: '5%', right: '5%', top: '12%', bottom: '15%', outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
            xAxis: { type: 'category', data: years.map(String) },
            yAxis: [
                { type: 'value', scale: true, name: this.indX.unit, nameTextStyle: { color: '#059669', fontSize: 11, align: 'left' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
                { type: 'value', scale: true, name: this.indY.unit, nameTextStyle: { color: '#2563eb', fontSize: 11, align: 'right' }, splitLine: { show: false } },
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
