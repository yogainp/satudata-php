import * as echarts from 'echarts/core';
import { BarChart, LineChart, ScatterChart } from 'echarts/charts';
import {
    DataZoomComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
} from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([
    LineChart,
    BarChart,
    ScatterChart,
    GridComponent,
    TooltipComponent,
    LegendComponent,
    DataZoomComponent,
    CanvasRenderer,
]);

window.echarts = echarts;

export function renderChartInto(el, option, registry) {
    if (!el) return null;
    let chart = registry.get(el);
    if (!chart) {
        chart = echarts.init(el, null, { renderer: 'canvas' });
        registry.set(el, chart);
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(() => {
                if (chart && !chart.isDisposed()) chart.resize();
            });
            ro.observe(el);
        }
    }
    chart.setOption(option, true);
    return chart;
}
