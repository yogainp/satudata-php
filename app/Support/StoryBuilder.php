<?php

namespace App\Support;

/**
 * Port dari src/lib/analytics/story-builder.ts (Phase 52).
 */
class StoryBuilder
{
    private const SKIP_NO_REGION = 'tidak memiliki record kab/kota pada deret tahunan';

    public static function buildStoryPayload(array $def, array $meta, array $regions, array $recordRows): array
    {
        $provinceCode = config('portal.provinceCode');
        $provinceName = config('portal.provinceName');
        $context = ['provinceCode' => $provinceCode, 'provinceName' => $provinceName];
        $regionNames = [];
        foreach ($regions as $r) {
            $regionNames[$r['code']] = $r['name'];
        }

        $analysisReady = AnalyticsCompute::selectAnalysisReadyIndicators($meta['qualityRows'] ?? []);
        $requestedSlugs = count($def['indicatorSlugs']) > 0
            ? $def['indicatorSlugs']
            : array_map(fn ($r) => $r['slug'], $analysisReady);

        $indicators = [];
        $excluded = [];
        foreach ($requestedSlugs as $slug) {
            $info = self::indicatorInfoFor($slug, $meta);
            if (! $info) {
                $quality = $meta['qualityBySlug'][$slug] ?? null;
                $excluded[] = [
                    'slug' => $slug,
                    'reason' => $quality
                        ? 'tier '.$quality['tier'].' — indikator tidak memenuhi standar kualitas untuk analisis'
                        : 'belum memiliki snapshot kualitas / belum ada data',
                ];
                continue;
            }
            $indicators[] = $info;
        }

        $slugByIndicatorId = [];
        foreach ($indicators as $info) {
            $indicatorId = $meta['qualityBySlug'][$info['slug']]['indicator_id'] ?? null;
            if ($indicatorId) {
                $slugByIndicatorId[(string) $indicatorId] = $info['slug'];
            }
        }

        $recordsBySlug = [];
        foreach ($recordRows as $row) {
            $slug = $slugByIndicatorId[(string) $row['indicatorId']] ?? null;
            if (! $slug) {
                continue;
            }
            $recordsBySlug[$slug][] = [
                'id' => $row['indicatorId'].'-'.$row['regionCode'].'-'.$row['year'],
                'dataset_id' => $row['indicatorId'],
                'region_code' => (string) $row['regionCode'],
                'region_name' => $regionNames[$row['regionCode']] ?? (string) $row['regionCode'],
                'category_id' => $row['categoryId'] ?? null,
                'category_code' => $row['categoryCode'] ?? null,
                'year' => (int) $row['year'],
                'period_type' => 'tahunan',
                'period_label' => (string) $row['year'],
                'value' => (float) $row['value'],
            ];
        }

        $needsRegionLevel = false;
        foreach ($def['sections'] as $section) {
            if (in_array($section['kind'], ['ranking-per-indicator', 'choropleth', 'share-table'], true)) {
                $needsRegionLevel = true;
                break;
            }
        }

        $payloadIndicators = [];
        foreach ($indicators as $info) {
            $records = $recordsBySlug[$info['slug']] ?? [];
            if ($needsRegionLevel && ! AnalyticsCompute::hasRegionLevelRecords($records, $provinceCode)) {
                $excluded[] = [
                    'slug' => $info['slug'],
                    'reason' => 'tier '.$info['tier'].' terpenuhi, namun '.self::SKIP_NO_REGION,
                ];
                continue;
            }
            $payloadIndicators[] = $info;
        }

        $qualityComputedAt = null;
        foreach ($meta['qualityRows'] ?? [] as $row) {
            if (! empty($row['computed_at'])) {
                $qualityComputedAt = $row['computed_at'];
                break;
            }
        }

        $sections = self::buildSections($def, $payloadIndicators, $recordsBySlug, $regionNames, $context);

        return [
            'storyId' => $def['id'],
            'title' => $def['title'],
            'description' => $def['description'],
            'indicators' => $payloadIndicators,
            'excluded' => $excluded,
            'regions' => array_map(fn ($r) => ['code' => $r['code'], 'name' => $r['name']], $regions),
            'provinceCode' => $provinceCode,
            'qualityComputedAt' => $qualityComputedAt,
            'sections' => $sections,
        ];
    }

    private static function indicatorInfoFor(string $slug, array $meta): ?array
    {
        $quality = $meta['qualityBySlug'][$slug] ?? null;
        if (! $quality || ! in_array($quality['tier'] ?? '', ['A', 'B'], true)) {
            return null;
        }
        $indicatorMeta = ! empty($quality['indicator_id'])
            ? ($meta['indicatorById'][(string) $quality['indicator_id']] ?? null)
            : null;

        return [
            'slug' => $slug,
            'name' => $indicatorMeta['name'] ?? $slug,
            'unit' => $indicatorMeta['unit'] ?? '',
            'method' => $indicatorMeta['method'] ?? null,
            'polarity' => $indicatorMeta['polarity'] ?? 'neutral',
            'tier' => $quality['tier'],
            'latestYear' => isset($quality['latest_year']) ? (int) $quality['latest_year'] : null,
            'stale' => $quality['tier'] === 'B',
            'datasetSlug' => $indicatorMeta['datasetSlug'] ?? null,
            'datasetTitle' => $indicatorMeta['datasetTitle'] ?? null,
        ];
    }

    private static function latestYearWithRegions(array $records): ?int
    {
        $perYear = [];
        foreach ($records as $r) {
            if (! empty($r['category_code'])) {
                continue;
            }
            $perYear[(int) $r['year']] = ($perYear[(int) $r['year']] ?? 0) + 1;
        }
        $eligible = [];
        foreach ($perYear as $year => $count) {
            if ($count >= 2) {
                $eligible[] = $year;
            }
        }
        rsort($eligible);

        return $eligible[0] ?? null;
    }

    private static function buildTrendItem(array $indicator, array $records, array $context): array
    {
        $series = AnalyticsCompute::computeTrendSeries($records, ['method' => $indicator['method']] + $context);

        return [
            'indicator' => $indicator,
            'years' => array_map(fn ($p) => $p['year'], $series),
            'data' => array_map(fn ($p) => $p['value'], $series),
            'reportedRegions' => array_map(fn ($p) => $p['reportedRegions'] ?? null, $series),
        ];
    }

    private static function regionValues(array $records, array $regionNames): array
    {
        return array_map(fn ($r) => [
            'regionCode' => (string) $r['region_code'],
            'regionName' => $r['region_name'] ?: ($regionNames[$r['region_code']] ?? (string) $r['region_code']),
            'value' => (float) $r['value'],
        ], $records);
    }

    private static function buildSections(array $def, array $indicators, array $recordsBySlug, array $regionNames, array $context): array
    {
        $sections = [];
        $indicatorBySlug = [];
        foreach ($indicators as $ind) {
            $indicatorBySlug[$ind['slug']] = $ind;
        }

        foreach ($def['sections'] as $spec) {
            $sectionSlugs = count($spec['indicators']) > 0
                ? $spec['indicators']
                : array_map(fn ($i) => $i['slug'], $indicators);

            switch ($spec['kind']) {
                case 'trend-multi':
                    $withData = [];
                    foreach ($sectionSlugs as $slug) {
                        if (! isset($indicatorBySlug[$slug])) {
                            continue;
                        }
                        $indicator = $indicatorBySlug[$slug];
                        $withData[] = [
                            'indicator' => $indicator,
                            'trend' => self::buildTrendItem($indicator, $recordsBySlug[$slug] ?? [], $context),
                        ];
                    }
                    $units = array_values(array_unique(array_map(fn ($it) => $it['indicator']['unit'], $withData)));
                    if (count($units) > 1) {
                        throw new \RuntimeException('Story "'.$def['id'].'" section "trend-multi" mencampur unit ('.implode(', ', $units).') — pecah per indikator.');
                    }
                    $yearSet = [];
                    foreach ($withData as $it) {
                        foreach ($it['trend']['years'] as $y) {
                            $yearSet[$y] = true;
                        }
                    }
                    $years = array_keys($yearSet);
                    sort($years);
                    $series = [];
                    $hasAggregatedYears = false;
                    foreach ($withData as $it) {
                        $indicator = $it['indicator'];
                        $trend = $it['trend'];
                        $valueByYear = [];
                        foreach ($trend['years'] as $idx => $y) {
                            $valueByYear[$y] = $trend['data'][$idx];
                        }
                        $series[] = [
                            'slug' => $indicator['slug'],
                            'name' => $indicator['name'],
                            'data' => array_map(fn ($y) => $valueByYear[$y] ?? null, $years),
                        ];
                        foreach ($trend['reportedRegions'] as $rr) {
                            if ($rr !== null) {
                                $hasAggregatedYears = true;
                            }
                        }
                    }
                    $sections[] = [
                        'kind' => 'trend-multi',
                        'title' => $spec['title'],
                        'note' => $spec['note'] ?? null,
                        'unit' => $withData[0]['indicator']['unit'] ?? '',
                        'years' => $years,
                        'series' => $series,
                        'hasAggregatedYears' => $hasAggregatedYears,
                    ];
                    break;

                case 'trend-per-indicator':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = $recordsBySlug[$slug] ?? [];
                        if (! $indicator || count($records) === 0) {
                            $skipped[] = ['slug' => $slug, 'reason' => self::SKIP_NO_REGION];
                            continue;
                        }
                        $items[] = self::buildTrendItem($indicator, $records, $context);
                    }
                    $sections[] = ['kind' => 'trend-per-indicator', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;

                case 'ranking-per-indicator':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = array_values(array_filter(
                            $recordsBySlug[$slug] ?? [],
                            fn ($r) => $r['region_code'] !== $context['provinceCode'] && empty($r['category_code'])
                        ));
                        if (! $indicator || count($records) === 0) {
                            $skipped[] = ['slug' => $slug, 'reason' => self::SKIP_NO_REGION];
                            continue;
                        }
                        $items[] = [
                            'indicator' => $indicator,
                            'records' => array_map(fn ($r) => [
                                'year' => (int) $r['year'],
                                'regionCode' => (string) $r['region_code'],
                                'value' => (float) $r['value'],
                            ], $records),
                        ];
                    }
                    $sections[] = ['kind' => 'ranking-per-indicator', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;

                case 'choropleth':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = array_values(array_filter(
                            $recordsBySlug[$slug] ?? [],
                            fn ($r) => $r['region_code'] !== $context['provinceCode'] && empty($r['category_code'])
                        ));
                        if (! $indicator || count($records) === 0) {
                            $skipped[] = ['slug' => $slug, 'reason' => self::SKIP_NO_REGION];
                            continue;
                        }
                        $grouped = AnalyticsCompute::groupRegionValuesByYear($records, fn ($code) => $regionNames[$code] ?? null);
                        $byYear = [];
                        foreach ($grouped as $year => $values) {
                            $byYear[$year] = array_map(fn ($v) => [
                                'code' => $v['regionCode'],
                                'name' => $v['regionName'] ?? $v['regionCode'],
                                'value' => $v['value'],
                            ], $values);
                        }
                        $items[] = ['indicator' => $indicator, 'byYear' => $byYear];
                    }
                    $sections[] = ['kind' => 'choropleth', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;

                case 'head-to-head':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = $recordsBySlug[$slug] ?? [];
                        ['provinceRecords' => $provinceRecords, 'regionRecords' => $regionRecords] = AnalyticsCompute::splitByScope($records, $context['provinceCode']);
                        $usableRegion = array_values(array_filter($regionRecords, fn ($r) => empty($r['category_code'])));
                        if (! $indicator || count($usableRegion) === 0) {
                            $skipped[] = ['slug' => $slug, 'reason' => self::SKIP_NO_REGION];
                            continue;
                        }
                        $perRegion = [];
                        foreach ($usableRegion as $r) {
                            $perRegion[$r['region_code']][] = $r;
                        }
                        $regionTrends = [];
                        foreach ($perRegion as $regionCode => $rows) {
                            $regionTrends[] = [
                                'regionCode' => (string) $regionCode,
                                'points' => AnalyticsCompute::computeTrendSeries($rows, ['method' => null] + $context),
                            ];
                        }
                        $gapYear = self::latestYearWithRegions($usableRegion);
                        $latestGap = null;
                        if ($gapYear !== null) {
                            $provinceValue = null;
                            foreach ($provinceRecords as $pr) {
                                if ((int) $pr['year'] === $gapYear && empty($pr['category_code'])) {
                                    $provinceValue = (float) $pr['value'];
                                    break;
                                }
                            }
                            $gapRecords = array_values(array_filter($usableRegion, fn ($r) => (int) $r['year'] === $gapYear));
                            $latestGap = [
                                'year' => $gapYear,
                                'gap' => AnalyticsCompute::computeRegionalGap(
                                    self::regionValues($gapRecords, $regionNames),
                                    ['provinceValue' => $provinceValue]
                                ),
                            ];
                        }
                        $items[] = [
                            'indicator' => $indicator,
                            'provinceTrend' => AnalyticsCompute::computeTrendSeries($provinceRecords, ['method' => null] + $context),
                            'regionTrends' => $regionTrends,
                            'latestGap' => $latestGap,
                        ];
                    }
                    $sections[] = ['kind' => 'head-to-head', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;

                case 'share-table':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = array_values(array_filter(
                            $recordsBySlug[$slug] ?? [],
                            fn ($r) => $r['region_code'] !== $context['provinceCode'] && empty($r['category_code'])
                        ));
                        $year = $indicator ? self::latestYearWithRegions($records) : null;
                        if (! $indicator || $year === null) {
                            $skipped[] = ['slug' => $slug, 'reason' => 'tidak ada tahun dengan ≥2 wilayah melapor'];
                            continue;
                        }
                        $yearRecords = array_values(array_filter($records, fn ($r) => (int) $r['year'] === $year));
                        $items[] = [
                            'indicator' => $indicator,
                            'year' => $year,
                            'share' => AnalyticsCompute::computeConcentrationShare(self::regionValues($yearRecords, $regionNames)),
                        ];
                    }
                    $sections[] = ['kind' => 'share-table', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;

                case 'yoy-table':
                    $items = [];
                    $skipped = [];
                    foreach ($sectionSlugs as $slug) {
                        $indicator = $indicatorBySlug[$slug] ?? null;
                        $records = $recordsBySlug[$slug] ?? [];
                        if (! $indicator || count($records) === 0) {
                            $skipped[] = ['slug' => $slug, 'reason' => 'tidak ada record tahunan'];
                            continue;
                        }
                        $series = AnalyticsCompute::computeTrendSeries($records, ['method' => $indicator['method']] + $context);
                        $filled = array_values(array_filter($series, fn ($p) => $p['value'] !== null));
                        usort($filled, fn ($a, $b) => $a['year'] <=> $b['year']);
                        $latest = $filled[count($filled) - 1] ?? null;
                        $items[] = [
                            'indicator' => $indicator,
                            'yoy' => AnalyticsCompute::computeYoY($series, ['polarity' => $indicator['polarity'], 'unit' => $indicator['unit']]),
                            'latestValue' => $latest['value'] ?? null,
                            'latestYear' => $latest['year'] ?? null,
                        ];
                    }
                    $sections[] = ['kind' => 'yoy-table', 'title' => $spec['title'], 'items' => $items, 'skipped' => $skipped];
                    break;
            }
        }

        return $sections;
    }
}
