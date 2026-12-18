<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\DatasetService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $summary = AnalyticsService::getAnalyticsHubSummary();

        return view('analytics.index', ['summary' => $summary]);
    }

    public function explore()
    {
        $payload = Cache::remember('analytics.explore.v3', 3600, function () {
            $provinceCode = (string) config('portal.provinceCode', '6100');
            $metaRows = DatasetService::metaRows();
            $regions = DatasetService::getRegions();

            $timeseriesIds = [];
            foreach ($metaRows as $d) {
                if (($d['dataset_nature'] ?? 'STATISTICAL_TIMESERIES') === 'STATISTICAL_TIMESERIES') {
                    $timeseriesIds[] = $d['id'];
                }
            }

            $recordsByDataset = [];
            if (count($timeseriesIds) > 0) {
                $rawRows = DB::table('data_records')
                    ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
                    ->whereIn('data_records.dataset_id', $timeseriesIds)
                    ->select(
                        'data_records.dataset_id',
                        'data_records.region_code',
                        'data_records.year',
                        'data_records.value',
                        'categories.code as category_code_join'
                    )
                    ->orderBy('data_records.year')
                    ->orderBy('data_records.id')
                    ->get();
                foreach ($rawRows as $r) {
                    $recordsByDataset[(string) $r->dataset_id][] = (array) $r;
                }
            }

            $indicators = [];
            foreach ($metaRows as $d) {
                if (($d['dataset_nature'] ?? 'STATISTICAL_TIMESERIES') !== 'STATISTICAL_TIMESERIES') {
                    continue;
                }
                $records = $recordsByDataset[(string) $d['id']] ?? [];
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

            return [
                'indicators' => $indicators,
                'regions' => array_values(array_map(fn ($r) => ['code' => (string) $r['code'], 'name' => $r['name']], $regions)),
                'provinceCode' => $provinceCode,
            ];
        });

        return view('analytics.explore', $payload);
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
