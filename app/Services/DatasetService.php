<?php

namespace App\Services;

use App\Support\Aggregation;
use App\Support\AnalyticsCompute;
use App\Support\Format;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatasetService
{
    private const TTL = 3600;

    private static ?array $fullMemo = null;

    /** Bersihkan seluruh cache baca setelah mutasi admin (featured/ingestion/topik). */
    public static function flushCache(): void
    {
        self::$fullMemo = null;
        Cache::flush();
    }

    /** Metadata lengkap dataset (organisasi, topik, kategori, SDI, insight, narasi aktif, target, resource, direktori). */
    public static function metaRows(): array
    {
        return Cache::remember('datasets.meta.v3', self::TTL, function () {
            $datasets = DB::table('datasets')->where('lifecycle_status', '!=', 'archived')->orderBy('title')->get()->map(fn ($r) => (array) $r)->all();
            $orgs = [];
            foreach (self::getOrganizations() as $org) {
                $orgs[$org['id']] = $org;
            }
            $topics = [];
            foreach (self::getTopics() as $topic) {
                $topics[$topic['id']] = $topic;
            }

            $categories = [];
            foreach (DB::table('categories')->orderBy('order_index')->get() as $c) {
                $categories[$c->dataset_id][] = (array) $c;
            }
            $sdi = [];
            foreach (DB::table('dataset_metadata_sdi')->get() as $m) {
                $sdi[$m->dataset_id] = (array) $m;
            }
            $insights = [];
            foreach (DB::table('dataset_insights')->get() as $i) {
                if (! isset($insights[$i->dataset_id])) {
                    $insights[$i->dataset_id] = (array) $i;
                }
            }

            $activeNarasiIds = array_values(array_filter(array_map(fn ($d) => $d['narasi_aktif_id'] ?? null, $datasets)));
            $narasi = [];
            if (count($activeNarasiIds) > 0) {
                foreach (DB::table('narasi_versi')->whereIn('id', $activeNarasiIds)->get() as $n) {
                    $narasi[$n->id] = (array) $n;
                }
            }

            $targets = [];
            foreach (DB::table('indicator_targets')->get() as $t) {
                $targets[$t->dataset_id][] = (array) $t;
            }
            $resources = [];
            foreach (DB::table('dataset_resources')->where('is_active', true)->orderBy('sort_order')->get() as $res) {
                $resources[$res->dataset_id][] = (array) $res;
            }
            $directory = [];
            foreach (DB::table('directory_items')->orderBy('order_index')->get() as $di) {
                $directory[$di->dataset_id][] = (array) $di;
            }

            $rows = [];
            foreach ($datasets as $d) {
                $id = $d['id'];
                $d['organization'] = isset($orgs[$d['organization_id']]) ? (array) $orgs[$d['organization_id']] : null;
                $d['topic'] = isset($topics[$d['topic_id']]) ? (array) $topics[$d['topic_id']] : null;
                $d['categories'] = $categories[$id] ?? [];
                $d['metadataSDI'] = $sdi[$id] ?? null;
                $d['insight'] = $insights[$id] ?? null;
                $d['narasi_aktif'] = ! empty($d['narasi_aktif_id']) ? ($narasi[$d['narasi_aktif_id']] ?? null) : null;
                $d['targets'] = $targets[$id] ?? [];
                $d['dataset_resources'] = $resources[$id] ?? [];
                $d['directory_items'] = $directory[$id] ?? [];
                $rows[] = $d;
            }

            return $rows;
        });
    }

    /** Ambil data_records khusus untuk satu dataset_id (hindari unserialize seluruh tabel). */
    public static function recordsForDataset(string $datasetId): array
    {
        return DB::table('data_records')
            ->leftJoin('regions', 'regions.code', '=', 'data_records.region_code')
            ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
            ->where('data_records.dataset_id', $datasetId)
            ->select(
                'data_records.*',
                'regions.name as region_name_join',
                'categories.code as category_code_join',
                'categories.name as category_name_join'
            )
            ->orderBy('data_records.year')
            ->orderBy('data_records.id')
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    /** Seluruh data_records terindeks per dataset_id (sudah join nama wilayah & kode kategori). */
    public static function recordsByDataset(): array
    {
        return Cache::remember('datasets.records.v3', self::TTL, function () {
            $rows = DB::table('data_records')
                ->leftJoin('regions', 'regions.code', '=', 'data_records.region_code')
                ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
                ->select(
                    'data_records.*',
                    'regions.name as region_name_join',
                    'categories.code as category_code_join',
                    'categories.name as category_name_join'
                )
                ->orderBy('data_records.year')
                ->orderBy('data_records.id')
                ->get();

            $grouped = [];
            foreach ($rows as $r) {
                $row = (array) $r;
                $grouped[$row['dataset_id']][] = $row;
            }

            return $grouped;
        });
    }

    /** Peta kualitas indikator keyed by indicator_id. */
    public static function qualityMap(): array
    {
        return Cache::remember('datasets.quality.v3', self::TTL, function () {
            $map = [];
            foreach (DB::table('indicator_quality')->get() as $row) {
                $row = (array) $row;
                if (empty($row['indicator_id'])) {
                    continue;
                }
                $row['tier_reasons'] = AnalyticsCompute::decodeJson($row['tier_reasons'] ?? []);
                $map[(string) $row['indicator_id']] = $row;
            }

            return $map;
        });
    }

    public static function getIndicatorQualityRows(): array
    {
        return array_values(self::qualityMap());
    }

    /** Statistik turunan katalog via RPC catalog_record_stats() (SQL GROUP BY). */
    public static function catalogStats(): array
    {
        return Cache::remember('datasets.catalog_stats.v3', self::TTL, function () {
            try {
                $rows = DB::select('select dataset_id, records_count, coverage_years, has_spatial, latest_year, latest_value, previous_value, provisional_count from public.catalog_record_stats()');
            } catch (\Throwable $e) {
                report($e);

                return [];
            }
            $map = [];
            foreach ($rows as $row) {
                $row = (array) $row;
                $map[(string) $row['dataset_id']] = [
                    'dataset_id' => (string) $row['dataset_id'],
                    'records_count' => (int) ($row['records_count'] ?? 0),
                    'coverage_years' => self::parsePgIntArray($row['coverage_years'] ?? []),
                    'has_spatial' => filter_var($row['has_spatial'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'latest_year' => $row['latest_year'] !== null ? (int) $row['latest_year'] : null,
                    'latest_value' => $row['latest_value'] !== null ? (float) $row['latest_value'] : null,
                    'previous_value' => $row['previous_value'] !== null ? (float) $row['previous_value'] : null,
                    'provisional_count' => (int) ($row['provisional_count'] ?? 0),
                ];
            }

            return $map;
        });
    }

    private static function parsePgIntArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_map('intval', $value);
        }
        if (! is_string($value) || $value === '' || $value === '{}') {
            return [];
        }
        $inner = trim($value, '{}');

        return array_values(array_map('intval', array_filter(explode(',', $inner), fn ($v) => $v !== '')));
    }

    private static function aggregationContext(): array
    {
        return [
            'provinceCode' => (string) config('portal.provinceCode'),
            'provinceName' => (string) config('portal.provinceName'),
        ];
    }

    /** Mapping satu dataset mentah + records mentah menjadi struktur DatasetWithDetails. */
    public static function mapLiveRow(array $raw, array $rawRecords = [], ?array $quality = null): array
    {
        $records = [];
        foreach ($rawRecords as $r) {
            if (($r['validation_status'] ?? null) === 'needs_review') {
                continue;
            }
            $records[] = [
                'id' => (string) $r['id'],
                'dataset_id' => $r['dataset_id'],
                'region_code' => (string) $r['region_code'],
                'region_name' => $r['region_name_join'] ?? $r['region_name'] ?? (string) $r['region_code'],
                'category_id' => $r['category_id'] ?? null,
                'category_code' => $r['category_code_join'] ?? $r['category_code'] ?? null,
                'year' => (int) $r['year'],
                'period_type' => $r['period_type'] ?: 'tahunan',
                'period_value' => $r['period_value'] !== null ? (int) $r['period_value'] : null,
                'period_label' => $r['period_label'] ?: (string) $r['year'],
                'value' => (float) $r['value'],
                'status' => $r['status'] ?: 'final',
                'note' => $r['note'] ?? null,
            ];
        }

        $context = self::aggregationContext();
        $unit = (string) ($raw['unit'] ?? '');
        $method = $raw['aggregation_method'] ?? null;
        $metrics = Aggregation::computeAggregatedMetrics($records, $unit, $method, $context);

        if (empty($metrics['latestRecord']) && count(array_filter($records, fn ($r) => ! empty($r['category_code']))) > 0) {
            $firstCategory = $raw['categories'][0]['code'] ?? null;
            if (! $firstCategory) {
                foreach ($records as $record) {
                    if (! empty($record['category_code'])) {
                        $firstCategory = $record['category_code'];
                        break;
                    }
                }
            }
            if ($firstCategory) {
                $metrics = Aggregation::computeCategoryMetrics($records, $unit, $method, $context, (string) $firstCategory);
            }
        }

        $activeNarrative = $raw['narasi_aktif'] ?? null;
        $legacyInsight = $raw['insight'] ?? null;
        if (is_array($legacyInsight) && isset($legacyInsight[0]) && is_array($legacyInsight[0])) {
            $legacyInsight = $legacyInsight[0];
        }
        $insight = null;
        if ($activeNarrative) {
            $insight = array_merge(is_array($legacyInsight) ? $legacyInsight : [], [
                'dataset_id' => $activeNarrative['dataset_id'] ?? ($raw['id'] ?? null),
                'headline' => $activeNarrative['headline'] ?? '',
                'narrative_body' => $activeNarrative['narrative_body'] ?? '',
                'review_status' => 'approved',
                'versi' => $activeNarrative['versi'] ?? null,
                'narrative_source' => $activeNarrative['source'] ?? null,
                'narrative_author' => $activeNarrative['author_name'] ?? null,
                'narrative_updated_at' => $activeNarrative['updated_at'] ?? null,
            ]);
        } elseif (is_array($legacyInsight)) {
            $insight = $legacyInsight;
        }

        $metadataSDI = $raw['metadataSDI'] ?? null;
        if (is_array($metadataSDI) && isset($metadataSDI[0]) && is_array($metadataSDI[0])) {
            $metadataSDI = $metadataSDI[0];
        }

        $targets = [];
        foreach (($raw['targets'] ?? []) as $t) {
            $targetValue = (float) ($t['target_value'] ?? 0);
            $targets[] = [
                'id' => (string) ($t['id'] ?? ''),
                'dataset_id' => $t['dataset_id'] ?? ($raw['id'] ?? null),
                'year' => (int) ($t['year'] ?? 0),
                'target_value' => $targetValue,
                'ik_type' => $t['ik_type'] ?? 'IKU',
                'tolerance_percent' => (float) ($t['tolerance_percent'] ?? 10),
                'achievement_status' => $t['achievement_status'] ?? ($targetValue > 0 ? 'at_risk' : 'on_track'),
                'notes' => $t['notes'] ?? null,
                'opd_obstacle_note' => $t['opd_obstacle_note'] ?? null,
                'completeness_percent' => (float) ($t['completeness_percent'] ?? 100),
                'is_simulated' => (bool) ($t['is_simulated'] ?? false),
            ];
        }

        $organization = $raw['organization'] ?? null;
        if (! $organization) {
            $organization = ['id' => '', 'name' => '-', 'slug' => '-'];
        }
        $topic = $raw['topic'] ?? null;
        if (! $topic) {
            $topic = ['id' => '', 'name' => '-', 'slug' => '-', 'icon' => 'folder'];
        } else {
            $topic['icon'] = $topic['icon'] ?? 'folder';
        }

        $categories = array_map(fn ($c) => [
            'id' => (string) $c['id'],
            'dataset_id' => (string) ($c['dataset_id'] ?? $raw['id']),
            'code' => $c['code'],
            'name' => $c['name'],
            'order_index' => (int) ($c['order_index'] ?? 0),
            'description' => $c['description'] ?? null,
        ], $raw['categories'] ?? []);

        $result = $raw;
        unset($result['narasi_aktif']);
        $result['title'] = Format::cleanTitle((string) ($raw['title'] ?? ''));
        $result['id'] = (string) $raw['id'];
        $result['organization'] = $organization;
        $result['topic'] = $topic;
        $result['categories'] = $categories;
        $result['records'] = $records;
        $result['latestRecord'] = $metrics['latestRecord'] ?? null;
        $result['previousRecord'] = $metrics['previousRecord'] ?? null;
        $result['deltaYoY'] = $metrics['deltaYoY'] ?? null;
        $result['insight'] = $insight;
        $result['metadataSDI'] = $metadataSDI;
        $result['directoryItems'] = array_map(fn ($di) => array_merge($di, [
            'properties' => AnalyticsCompute::decodeJson($di['properties'] ?? null),
        ]), $raw['directory_items'] ?? []);
        $result['resources'] = $raw['dataset_resources'] ?? [];
        $result['nature'] = $raw['nature'] ?? 'STATISTICAL_TIMESERIES';
        $result['targets'] = $targets;
        $result['quality'] = $quality;
        $result['has_categories'] = (bool) ($raw['has_categories'] ?? false);
        $result['is_featured'] = (bool) ($raw['is_featured'] ?? false);
        $rawPresentation = $raw['presentation_config'] ?? null;
        if (is_string($rawPresentation) && $rawPresentation !== '') {
            $rawPresentation = json_decode($rawPresentation, true);
        }
        $result['presentation_config'] = is_array($rawPresentation) ? $rawPresentation : null;
        $result['presentation'] = \App\Support\TablePresentation::resolve($result);
        unset($result['dataset_resources'], $result['directory_items']);

        return $result;
    }

    /** Semua dataset lengkap (meta + records + quality), dimemoize per request. */
    public static function allFullDatasets(): array
    {
        if (self::$fullMemo !== null) {
            return self::$fullMemo;
        }
        $meta = self::metaRows();
        $recordsBy = self::recordsByDataset();
        $qualityMap = self::qualityMap();

        $list = [];
        foreach ($meta as $m) {
            $indicatorId = $m['indicator_id'] ?? null;
            $quality = $indicatorId ? ($qualityMap[(string) $indicatorId] ?? null) : null;
            $list[] = self::mapLiveRow($m, $recordsBy[$m['id']] ?? [], $quality);
        }

        return self::$fullMemo = $list;
    }

    private static function filterDatasets(array $list, array $filters = []): array
    {
        $query = isset($filters['query']) ? mb_strtolower(trim((string) $filters['query'])) : '';
        $topicSlug = $filters['topicSlug'] ?? null;
        $orgSlug = $filters['orgSlug'] ?? null;
        $frequency = $filters['frequency'] ?? null;
        $polarity = $filters['polarity'] ?? null;
        $nature = $filters['nature'] ?? null;
        $dataStatus = $filters['dataStatus'] ?? null;
        $status = $filters['status'] ?? null;

        $results = [];
        foreach ($list as $d) {
            if ($query !== '') {
                $hay = mb_strtolower(($d['title'] ?? '').' '.($d['description'] ?? '').' '.($d['organization']['name'] ?? '').' '.($d['topic']['name'] ?? ''));
                if (! str_contains($hay, $query)) {
                    continue;
                }
            }
            if ($topicSlug && $topicSlug !== 'all' && (($d['topic']['slug'] ?? null) !== $topicSlug)) {
                continue;
            }
            if ($orgSlug && $orgSlug !== 'all' && (($d['organization']['slug'] ?? null) !== $orgSlug)) {
                continue;
            }
            if ($frequency && $frequency !== 'all' && (($d['frequency'] ?? null) !== $frequency)) {
                continue;
            }
            if ($polarity && $polarity !== 'all' && (($d['polarity'] ?? null) !== $polarity)) {
                continue;
            }
            if ($nature && $nature !== 'all' && (($d['nature'] ?? null) !== $nature)) {
                continue;
            }
            if ($dataStatus && $dataStatus !== 'all' && (($d['data_status'] ?? 'provisional') !== $dataStatus)) {
                continue;
            }
            if ($status === 'provisional') {
                $d['records'] = array_values(array_filter($d['records'] ?? [], fn ($r) => ($r['status'] ?? '') === 'provisional'));
            } elseif ($status === 'final') {
                $d['records'] = array_values(array_filter($d['records'] ?? [], fn ($r) => ($r['status'] ?? '') === 'final'));
            }
            $results[] = $d;
        }

        return $results;
    }

    public static function getDatasets(array $filters = []): array
    {
        return self::filterDatasets(self::allFullDatasets(), $filters);
    }

    public static function getDatasetBySlug(string $slug): ?array
    {
        $aliases = [
            'persentase-kemantapan-jalan-provinsi-kalbar' => 'persentase-kemantapan-jalan-provinsi',
            'indeks-pembangunan-manusia-ipm-kalbar' => 'indeks-pembangunan-manusia-kalbar',
            'produksi-padi-gabah-kering-giling-kalbar' => 'produksi-padi-kalbar',
        ];
        $effectiveSlug = $aliases[$slug] ?? $slug;

        return Cache::remember('datasets.slug.'.$effectiveSlug, self::TTL, function () use ($effectiveSlug) {
            $meta = self::metaRows();
            $found = null;
            foreach ($meta as $m) {
                if ($m['slug'] === $effectiveSlug) {
                    $found = $m;
                    break;
                }
            }
            if (! $found) {
                return null;
            }
            $records = self::recordsForDataset((string) $found['id']);
            $quality = null;
            if (! empty($found['indicator_id'])) {
                $quality = self::qualityMap()[(string) $found['indicator_id']] ?? null;
            }

            return self::mapLiveRow($found, $records, $quality);
        });
    }

    public static function getDatasetSlugById(string $id): ?string
    {
        $key = trim($id);
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $key)) {
            return null;
        }
        $slug = DB::table('datasets')->where('id', $key)->value('slug');

        return $slug ?: null;
    }

    public static function getMacroStats(): array
    {
        return Cache::remember('datasets.macro_stats.v3', self::TTL, function () {
            $row = DB::selectOne(
                "select
                    (select count(*) from datasets) as total_indicators,
                    (select count(*) from data_records) as total_records,
                    (select count(*) from organizations) as total_opd,
                    (select count(*) from regions where type in ('provinsi', 'kabupaten', 'kota')) as total_regions"
            );

            return [
                'totalIndicators' => (int) ($row->total_indicators ?? 0),
                'totalRecords' => (int) ($row->total_records ?? 0),
                'totalOPD' => (int) ($row->total_opd ?? 0),
                'totalRegions' => (int) ($row->total_regions ?? 0),
                'isLiveSupabase' => true,
            ];
        });
    }

    public static function getOrganizations(): array
    {
        return Cache::remember('datasets.organizations.v3', self::TTL, function () {
            return DB::table('organizations')->orderBy('name')->get()->map(fn ($r) => (array) $r)->all();
        });
    }

    public static function getTopics(): array
    {
        return Cache::remember('datasets.topics.v3', self::TTL, function () {
            return DB::table('topics')
                ->leftJoin('datasets', 'datasets.topic_id', '=', 'topics.id')
                ->select('topics.*', DB::raw('count(datasets.id) as dataset_count'))
                ->groupBy('topics.id')
                ->orderBy('topics.name')
                ->get()
                ->map(function ($r) {
                    $row = (array) $r;
                    $row['datasetCount'] = (int) ($row['dataset_count'] ?? 0);
                    unset($row['dataset_count']);

                    return $row;
                })
                ->all();
        });
    }

    public static function getRegions(): array
    {
        return Cache::remember('datasets.regions.v3', self::TTL, function () {
            return DB::table('regions')
                ->whereIn('type', ['provinsi', 'kabupaten', 'kota'])
                ->where('is_active', true)
                ->orderBy('code')
                ->get()
                ->map(fn ($r) => (array) $r)
                ->all();
        });
    }

    /** Deret sparkline provinsi untuk dataset unggulan. */
    public static function getFeaturedSparklines(array $datasetIds): array
    {
        $ids = array_values(array_unique(array_filter($datasetIds)));
        if (count($ids) === 0) {
            return [];
        }
        sort($ids);
        $key = 'datasets.sparklines.'.md5(implode(',', $ids));

        return Cache::remember($key, self::TTL, function () use ($ids) {
            try {
                $rows = DB::table('data_records')
                    ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
                    ->whereIn('data_records.dataset_id', $ids)
                    ->where('data_records.region_code', config('portal.provinceCode'))
                    ->orderBy('data_records.year')
                    ->orderBy('data_records.id')
                    ->select('data_records.dataset_id', 'data_records.year', 'data_records.value', 'data_records.period_type', 'data_records.validation_status', 'categories.code as category_code')
                    ->get();
            } catch (\Throwable $e) {
                report($e);

                return [];
            }

            $grouped = [];
            foreach ($rows as $row) {
                if ($row->validation_status === 'needs_review') {
                    continue;
                }
                if ($row->category_code && $row->category_code !== 'P0') {
                    continue;
                }
                $id = (string) $row->dataset_id;
                $label = (string) (int) $row->year;
                $value = $row->value;
                if (! is_numeric($value)) {
                    continue;
                }
                $exists = false;
                foreach ($grouped[$id] ?? [] as $p) {
                    if ($p['label'] === $label) {
                        $exists = true;
                        break;
                    }
                }
                if (! $exists) {
                    $grouped[$id][] = ['label' => $label, 'value' => (float) $value];
                }
            }

            return $grouped;
        });
    }

    /** Daftar ringkas dataset unggulan (ter-cache). */
    public static function getFeaturedSummary(): array
    {
        return Cache::remember('datasets.featured_summary.v3', self::TTL, function () {
            return DB::table('datasets')
                ->where('is_featured', true)
                ->select('id', 'slug', 'title')
                ->get()
                ->map(fn ($r) => (array) $r)
                ->all();
        });
    }

    /** Katalog ringan (tanpa records) — hanya dataset yang punya record. */
    public static function getDatasetsForCatalog(array $filters = []): array
    {
        $all = Cache::remember('datasets.catalog.v3', self::TTL, function () {
            return array_values(array_filter(
                self::buildSummaryRows(),
                fn ($d) => ($d['records_count'] ?? 0) > 0
            ));
        });

        return self::filterDatasets($all, $filters);
    }

    /** Ringkasan seluruh dataset non-arsip (termasuk metadata-only) tanpa memuat raw records. */
    public static function getDatasetsForSummary(array $filters = []): array
    {
        $all = Cache::remember('datasets.summary.v3', self::TTL, fn () => self::buildSummaryRows());

        return self::filterDatasets($all, $filters);
    }

    private static function buildSummaryRows(): array
    {
        $metaRows = self::metaRows();
        $stats = self::catalogStats();
        $qualityMap = self::qualityMap();

        $regionCounts = [];
        try {
            $rcRows = DB::table('data_records')
                ->select('dataset_id', DB::raw('count(distinct region_code) as region_count'))
                ->groupBy('dataset_id')
                ->get();
            foreach ($rcRows as $row) {
                $regionCounts[(string) $row->dataset_id] = (int) $row->region_count;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $result = [];
        foreach ($metaRows as $m) {
            $stat = $stats[(string) $m['id']] ?? null;
            $recordsCount = $stat ? (int) $stat['records_count'] : 0;
            $latestValue = $stat['latest_value'] ?? 0.0;
            $prevValue = $stat['previous_value'] ?? null;
            $deltaYoY = ($prevValue !== null && $prevValue != 0.0)
                ? (($latestValue - $prevValue) / abs($prevValue)) * 100
                : 0.0;

            $organization = $m['organization'] ?? null;
            $topic = $m['topic'] ?? null;
            $categories = [];
            foreach ($m['categories'] ?? [] as $c) {
                $categories[] = [
                    'id' => (string) $c['id'],
                    'dataset_id' => (string) $m['id'],
                    'code' => $c['code'],
                    'name' => $c['name'],
                    'order_index' => (int) ($c['order_index'] ?? 0),
                ];
            }

            $d = [
                'id' => (string) $m['id'],
                'organization_id' => (string) $m['organization_id'],
                'topic_id' => (string) $m['topic_id'],
                'title' => Format::cleanTitle((string) $m['title']),
                'slug' => $m['slug'],
                'description' => $m['description'],
                'unit' => $m['unit'],
                'data_type' => $m['data_type'],
                'frequency' => $m['frequency'],
                'polarity' => $m['polarity'],
                'has_categories' => (bool) $m['has_categories'],
                'is_featured' => (bool) $m['is_featured'],
                'nature' => $m['nature'] ?? 'STATISTICAL_TIMESERIES',
                'data_status' => $m['data_status'] ?? null,
                'created_at' => $m['created_at'] ?? null,
                'updated_at' => $m['updated_at'] ?? null,
                'aggregation_method' => $m['aggregation_method'] ?? null,
                'indicator_id' => $m['indicator_id'] ?? null,
                'alias_slugs' => $m['alias_slugs'] ?? [],
                'organization' => $organization
                    ? array_merge($organization, ['id' => (string) ($organization['id'] ?? ''), 'name' => $organization['name'] ?? '-', 'slug' => $organization['slug'] ?? '-'])
                    : ['id' => '', 'name' => '-', 'slug' => '-'],
                'topic' => $topic
                    ? array_merge($topic, ['id' => (string) ($topic['id'] ?? ''), 'name' => $topic['name'] ?? '-', 'slug' => $topic['slug'] ?? '-', 'icon' => $topic['icon'] ?? 'folder'])
                    : ['id' => '', 'name' => '-', 'slug' => '-', 'icon' => 'folder'],
                'categories' => $categories,
                'metadataSDI' => $m['metadataSDI'] ?? null,
                'insight' => $m['narasi_aktif']
                    ? ['headline' => $m['narasi_aktif']['headline'] ?? '', 'narrative_body' => $m['narasi_aktif']['narrative_body'] ?? '']
                    : ($m['insight'] ?? null),
                'resources' => $m['dataset_resources'] ?? [],
                'records' => [],
                'coverage_years' => ($stat && count($stat['coverage_years'])) ? $stat['coverage_years'] : [],
                'has_spatial' => $stat ? (bool) $stat['has_spatial'] : false,
                'records_count' => $recordsCount,
                'region_count' => $regionCounts[(string) $m['id']] ?? 0,
                'has_provisional' => $stat ? ($stat['provisional_count'] > 0) : false,
                'latestRecord' => ($stat && $stat['latest_year'])
                    ? [
                        'id' => 'catalog-'.$m['id'],
                        'dataset_id' => (string) $m['id'],
                        'region_code' => (string) config('portal.provinceCode'),
                        'year' => $stat['latest_year'],
                        'period_type' => $m['frequency'],
                        'period_label' => (string) $stat['latest_year'],
                        'value' => $latestValue,
                    ]
                    : null,
                'deltaYoY' => $deltaYoY,
                'quality' => ! empty($m['indicator_id']) ? ($qualityMap[(string) $m['indicator_id']] ?? null) : null,
            ];
            $result[] = $d;
        }

        return $result;
    }

    public static function getDatasetsForSearch(): array
    {
        $catalog = self::getDatasetsForCatalog();
        $provinceCode = (string) config('portal.provinceCode');

        return array_map(function ($d) use ($provinceCode) {
            return [
                'id' => $d['id'],
                'slug' => $d['slug'],
                'title' => $d['title'],
                'description' => $d['description'],
                'unit' => $d['unit'],
                'frequency' => $d['frequency'],
                'polarity' => $d['polarity'],
                'is_featured' => (bool) $d['is_featured'],
                'has_categories' => (bool) $d['has_categories'],
                'organization' => ['name' => $d['organization']['name'], 'slug' => $d['organization']['slug']],
                'topic' => ['name' => $d['topic']['name'], 'slug' => $d['topic']['slug']],
                'metadataSDI' => $d['metadataSDI'],
                'hasSpatial' => (bool) ($d['has_spatial'] ?? false),
                'latestYear' => $d['latestRecord']['year'] ?? 0,
                'latestValue' => $d['latestRecord']['value'] ?? 0,
            ];
        }, $catalog);
    }

    public static function dataStatus(array $dataset): string
    {
        $recordCount = isset($dataset['records_count'])
            ? (int) $dataset['records_count']
            : count($dataset['records'] ?? []);
        if ($recordCount === 0) {
            return 'metadata_only';
        }
        if (! empty($dataset['data_status'])) {
            return $dataset['data_status'];
        }

        return str_starts_with((string) $dataset['slug'], 'indikator-') ? 'verified' : 'provisional';
    }
}
