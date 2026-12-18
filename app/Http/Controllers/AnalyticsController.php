<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\DatasetService;

class AnalyticsController extends Controller
{
    public function index()
    {
        $summary = AnalyticsService::getAnalyticsHubSummary();

        return view('analytics.index', ['summary' => $summary]);
    }

    public function explore()
    {
        $provinceCode = (string) config('portal.provinceCode', '6100');
        $metaRows = DatasetService::metaRows();
        $recordsByDataset = DatasetService::recordsByDataset();
        $regions = DatasetService::getRegions();

        $indicators = [];
        foreach ($metaRows as $d) {
            if (($d['dataset_nature'] ?? 'STATISTICAL_TIMESERIES') !== 'STATISTICAL_TIMESERIES') {
                continue;
            }
            $records = $recordsByDataset[$d['id']] ?? [];
            if (count($records) === 0) {
                continue;
            }

            $defaultCatCode = ! empty($d['categories'][0]['code']) ? (string) $d['categories'][0]['code'] : null;
            $byYearRegion = [];
            $kabYearSet = [];
            foreach ($records as $r) {
                if (! empty($d['has_categories']) && $defaultCatCode !== null) {
                    $rcat = (string) ($r['category_code_join'] ?? $r['category_code'] ?? '');
                    if ($rcat !== '' && $rcat !== $defaultCatCode) {
                        continue;
                    }
                }
                $yr = (int) $r['year'];
                $rc = (string) $r['region_code'];
                $byYearRegion[$yr][$rc] = (float) $r['value'];
                if ($rc !== $provinceCode) {
                    $kabYearSet[$yr] = true;
                }
            }

            if (count($byYearRegion) === 0) {
                continue;
            }

            ksort($byYearRegion);
            $indicators[] = [
                'slug' => $d['slug'],
                'title' => $d['title'],
                'unit' => $d['unit'] ?? '-',
                'polarity' => $d['polarity'] ?? 'positive',
                'topic' => $d['topic']['name'] ?? 'Umum',
                'org' => $d['organization']['name'] ?? '-',
                'has_spatial' => count($kabYearSet) > 0,
                'years' => array_keys($byYearRegion),
                'series' => $byYearRegion,
            ];
        }

        usort($indicators, fn ($a, $b) => ($b['has_spatial'] <=> $a['has_spatial']) ?: strcmp($a['title'], $b['title']));

        return view('analytics.explore', [
            'indicators' => $indicators,
            'regions' => array_values(array_map(fn ($r) => ['code' => (string) $r['code'], 'name' => $r['name']], $regions)),
            'provinceCode' => $provinceCode,
        ]);
    }

    public function show(string $story)
    {
        $payload = AnalyticsService::getStoryPayload($story);
        if (! $payload) {
            abort(404);
        }

        return view('analytics.show', [
            'payload' => $payload,
            'svgPaths' => \App\Services\SpatialService::svgPaths(),
        ]);
    }
}
