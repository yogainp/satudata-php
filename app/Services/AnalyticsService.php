<?php

namespace App\Services;

use App\Support\AnalyticsCompute;
use App\Support\AnalyticsRegistry;
use App\Support\StoryBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    private const TTL = 3600;

    public static function flushCache(): void
    {
        Cache::flush();
    }

    private static function pickDataset(array $rows): ?array
    {
        if (count($rows) === 0) {
            return null;
        }
        usort($rows, fn ($a, $b) => strcmp((string) $a['slug'], (string) $b['slug']));
        $chosen = null;
        foreach ($rows as $row) {
            if (($row['nature'] ?? null) === 'STATISTICAL_TIMESERIES') {
                $chosen = $row;
                break;
            }
        }
        $chosen ??= $rows[0];
        $polarity = in_array($chosen['polarity'] ?? '', ['negative', 'neutral'], true) ? $chosen['polarity'] : 'positive';

        return [
            'slug' => (string) $chosen['slug'],
            'title' => (string) $chosen['title'],
            'polarity' => $polarity,
        ];
    }

    public static function meta(): array
    {
        return Cache::remember('analytics.meta.v3', self::TTL, function () {
            $qualityRows = DatasetService::getIndicatorQualityRows();
            $meta = [
                'qualityRows' => $qualityRows,
                'indicatorById' => [],
                'qualityBySlug' => [],
            ];
            foreach ($qualityRows as $row) {
                $meta['qualityBySlug'][$row['slug']] = $row;
            }

            $indicatorIds = array_values(array_unique(array_filter(array_map(fn ($r) => $r['indicator_id'] ?? null, $qualityRows))));
            if (count($indicatorIds) === 0) {
                return $meta;
            }

            foreach (DB::table('indicators')->whereIn('id', $indicatorIds)->get() as $row) {
                $meta['indicatorById'][(string) $row->id] = [
                    'slug' => (string) $row->slug,
                    'name' => (string) $row->name,
                    'unit' => (string) ($row->unit ?? ''),
                    'method' => $row->aggregation_method ? (string) $row->aggregation_method : null,
                    'datasetSlug' => null,
                    'datasetTitle' => null,
                    'polarity' => 'neutral',
                ];
            }

            $byIndicator = [];
            foreach (DB::table('datasets')->whereIn('indicator_id', $indicatorIds)->select('indicator_id', 'slug', 'title', 'polarity', 'nature')->get() as $row) {
                if (! $row->indicator_id) {
                    continue;
                }
                $byIndicator[(string) $row->indicator_id][] = [
                    'slug' => (string) $row->slug,
                    'title' => (string) $row->title,
                    'polarity' => (string) ($row->polarity ?? 'neutral'),
                    'nature' => $row->nature ?? null,
                ];
            }
            foreach ($byIndicator as $indicatorId => $rows) {
                $chosen = self::pickDataset($rows);
                if ($chosen && isset($meta['indicatorById'][(string) $indicatorId])) {
                    $meta['indicatorById'][(string) $indicatorId]['datasetSlug'] = $chosen['slug'];
                    $meta['indicatorById'][(string) $indicatorId]['datasetTitle'] = $chosen['title'];
                    $meta['indicatorById'][(string) $indicatorId]['polarity'] = $chosen['polarity'];
                }
            }

            return $meta;
        });
    }

    private static function sourcePriority(?string $source): int
    {
        return match ($source) {
            'manual' => 1,
            'bps_web' => 2,
            'simdasi' => 3,
            'api' => 4,
            'harvest' => 5,
            default => 6,
        };
    }

    private static function fetchStoryRecords(array $indicatorIds): array
    {
        if (count($indicatorIds) === 0) {
            return [];
        }
        $rows = DB::table('data_records')
            ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
            ->whereIn('data_records.indicator_id', $indicatorIds)
            ->where('data_records.period_type', 'tahunan')
            ->where('data_records.validation_status', '!=', 'needs_review')
            ->select(
                'data_records.indicator_id',
                'data_records.region_code',
                'data_records.year',
                'data_records.value',
                'data_records.category_id',
                'data_records.source',
                'categories.code as category_code',
                'categories.name as category_name'
            )
            ->get();

        $best = [];
        foreach ($rows as $raw) {
            $indicatorId = (string) $raw->indicator_id;
            $key = $indicatorId.'|'.$raw->region_code.'|'.$raw->year.'|'.($raw->category_id ?? '-');
            if (! is_numeric($raw->value)) {
                continue;
            }
            $priority = self::sourcePriority($raw->source);
            $row = [
                'indicatorId' => $indicatorId,
                'regionCode' => (string) $raw->region_code,
                'year' => (int) $raw->year,
                'value' => (float) $raw->value,
                'categoryId' => $raw->category_id ? (string) $raw->category_id : null,
                'categoryCode' => $raw->category_code ?? null,
                'categoryName' => $raw->category_name ?? null,
            ];
            if (! isset($best[$key]) || $priority < $best[$key]['priority']) {
                $best[$key] = ['priority' => $priority, 'row' => $row];
            }
        }

        return array_values(array_map(fn ($e) => $e['row'], $best));
    }

    public static function getStoryPayload(string $storyId): ?array
    {
        $def = AnalyticsRegistry::get($storyId);
        if (! $def) {
            return null;
        }
        $meta = self::meta();
        $regions = DatasetService::getRegions();

        $analysisReady = AnalyticsCompute::selectAnalysisReadyIndicators($meta['qualityRows']);
        $readySlugs = [];
        foreach ($analysisReady as $r) {
            $readySlugs[$r['slug']] = true;
        }
        $requestedSlugs = count($def['indicatorSlugs']) > 0
            ? $def['indicatorSlugs']
            : array_map(fn ($r) => $r['slug'], $analysisReady);
        $eligibleSlugs = array_values(array_filter($requestedSlugs, fn ($slug) => isset($readySlugs[$slug])));
        $includedIds = [];
        foreach ($eligibleSlugs as $slug) {
            $id = $meta['qualityBySlug'][$slug]['indicator_id'] ?? null;
            if ($id) {
                $includedIds[] = (string) $id;
            }
        }

        sort($eligibleSlugs);
        $cacheKey = 'analytics.story_records.'.$storyId.'.'.md5(implode(',', $eligibleSlugs) ?: 'kosong');
        $recordRows = Cache::remember($cacheKey, self::TTL, fn () => self::fetchStoryRecords($includedIds));

        return StoryBuilder::buildStoryPayload($def, $meta, $regions, $recordRows);
    }

    public static function getAnalyticsHubSummary(): array
    {
        $meta = self::meta();
        $analysisReady = AnalyticsCompute::selectAnalysisReadyIndicators($meta['qualityRows']);
        $readyBySlug = [];
        foreach ($analysisReady as $r) {
            $readyBySlug[$r['slug']] = $r;
        }

        $tierCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        foreach ($meta['qualityRows'] as $row) {
            $tier = $row['tier'] ?? '';
            if (isset($tierCounts[$tier])) {
                $tierCounts[$tier]++;
            }
        }

        $stories = [];
        foreach (AnalyticsRegistry::all() as $def) {
            $selected = count($def['indicatorSlugs']) === 0
                ? array_map(fn ($r) => $r['slug'], $analysisReady)
                : $def['indicatorSlugs'];
            $eligible = array_values(array_filter($selected, fn ($slug) => isset($readyBySlug[$slug])));
            $stories[] = [
                'storyId' => $def['id'],
                'href' => '/analisis/'.$def['id'],
                'title' => $def['title'],
                'description' => $def['description'],
                'eligibleCount' => count($eligible),
                'declaredCount' => count($selected),
                'tierCounts' => [
                    'A' => count(array_filter($eligible, fn ($s) => ($readyBySlug[$s]['tier'] ?? null) === 'A')),
                    'B' => count(array_filter($eligible, fn ($s) => ($readyBySlug[$s]['tier'] ?? null) === 'B')),
                ],
                'runtimeSelection' => count($def['indicatorSlugs']) === 0,
            ];
        }

        $computedAt = null;
        foreach ($meta['qualityRows'] as $row) {
            if (! empty($row['computed_at'])) {
                $computedAt = $row['computed_at'];
                break;
            }
        }

        return [
            'tierCounts' => $tierCounts,
            'stories' => $stories,
            'qualityComputedAt' => $computedAt,
            'isDemoMode' => false,
        ];
    }
}
