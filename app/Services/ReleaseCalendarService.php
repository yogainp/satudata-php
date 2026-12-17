<?php

namespace App\Services;

use App\Support\AnalyticsCompute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReleaseCalendarService
{
    private const TTL = 3600;

    private const MONTH_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function flushCache(): void
    {
        Cache::forget('release_calendar.items.v3');
    }

    public static function allItems(): array
    {
        return Cache::remember('release_calendar.items.v3', self::TTL, function () {
            $rows = DB::table('jadwal_rilis_opd')->orderBy('id')->get();
            $items = [];
            foreach ($rows as $row) {
                $releaseMonths = AnalyticsCompute::decodeJson($row->release_months ?? []);
                if (! is_array($releaseMonths)) {
                    $releaseMonths = [];
                }
                $releaseMonths = array_values(array_map('intval', array_filter($releaseMonths, 'is_numeric')));
                $sourceRefs = AnalyticsCompute::decodeJson($row->source_refs ?? []);
                if (! is_array($sourceRefs)) {
                    $sourceRefs = [];
                }
                $items[] = [
                    'id' => $row->kode_rel ?: ('db-'.$row->id),
                    'title' => (string) $row->title,
                    'producer' => (string) $row->producer_name,
                    'scheduleRaw' => (string) ($row->schedule_raw ?? ''),
                    'releaseMonths' => $releaseMonths,
                    'scheduleStatus' => (string) $row->schedule_status,
                    'periodicity' => (string) ($row->periodicity ?? ''),
                    'unit' => (string) ($row->unit ?? ''),
                    'classification' => (string) ($row->classification ?? ''),
                    'sector' => (string) ($row->sector ?? ''),
                    'definition' => (string) ($row->definition ?? ''),
                    'concept' => (string) ($row->concept ?? ''),
                    'catalogSlug' => $row->catalog_slug ?: null,
                    'catalogScore' => $row->catalog_score !== null ? (float) $row->catalog_score : null,
                    'sourceRefs' => $sourceRefs,
                ];
            }

            return $items;
        });
    }

    public static function applyReleaseFilters(array $items, ?array $query): array
    {
        if (! $query) {
            return array_values($items);
        }
        $result = array_values($items);

        if (isset($query['month']) && $query['month'] !== 'all' && $query['month'] !== null && $query['month'] !== '') {
            $target = (int) $query['month'];
            $result = array_values(array_filter($result, fn ($item) => in_array($target, $item['releaseMonths'], true)));
        }
        if (! empty($query['producer']) && $query['producer'] !== 'all') {
            $p = mb_strtolower((string) $query['producer']);
            $result = array_values(array_filter($result, fn ($item) => mb_strtolower($item['producer']) === $p));
        }
        if (! empty($query['periodicity']) && $query['periodicity'] !== 'all') {
            $per = mb_strtolower((string) $query['periodicity']);
            $result = array_values(array_filter($result, fn ($item) => mb_strtolower($item['periodicity'] ?: '(tidak disebutkan)') === $per));
        }
        if (! empty($query['search']) && trim((string) $query['search']) !== '') {
            $q = mb_strtolower(trim((string) $query['search']));
            $result = array_values(array_filter($result, function ($item) use ($q) {
                $hay = mb_strtolower(implode(' ', [
                    $item['title'], $item['producer'], $item['sector'], $item['scheduleRaw'], $item['definition'], $item['definitionSnippet'] ?? '',
                ]));

                return str_contains($hay, $q);
            }));
        }

        return $result;
    }

    public static function toCard(array $item): array
    {
        return [
            'id' => $item['id'],
            'title' => $item['title'],
            'producer' => $item['producer'],
            'scheduleRaw' => $item['scheduleRaw'],
            'releaseMonths' => $item['releaseMonths'],
            'periodicity' => $item['periodicity'],
            'unit' => $item['unit'],
            'classification' => $item['classification'],
            'sector' => $item['sector'],
            'definitionSnippet' => \App\Support\Format::snippet($item['definition'], 120),
            'catalogSlug' => $item['catalogSlug'],
            'catalogScore' => $item['catalogScore'],
        ];
    }

    public static function getReleaseSchedules(?array $query = null): array
    {
        return self::applyReleaseFilters(self::allItems(), $query);
    }

    public static function getReleaseCards(?array $query = null): array
    {
        return array_map([self::class, 'toCard'], self::getReleaseSchedules($query));
    }

    public static function getReleasePage(?array $query, int $page, int $pageSize): array
    {
        $filtered = self::applyReleaseFilters(self::allItems(), $query);
        $safePage = max(1, $page);
        $safeSize = max(1, min(100, $pageSize));
        $start = ($safePage - 1) * $safeSize;
        $totalPages = max(1, (int) ceil(count($filtered) / $safeSize));

        return [
            'items' => array_map([self::class, 'toCard'], array_slice($filtered, $start, $safeSize)),
            'total' => count($filtered),
            'page' => $safePage,
            'pageSize' => $safeSize,
            'totalPages' => $totalPages,
        ];
    }

    public static function getReleaseScheduleById(string $id): ?array
    {
        foreach (self::allItems() as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    public static function getReleaseCalendarStats(): array
    {
        $items = self::allItems();
        $producers = [];
        $monthCount = array_fill(1, 12, 0);
        $classificationCounts = ['terbuka' => 0, 'tertutup' => 0, 'tidakDisebutkan' => 0];

        foreach ($items as $item) {
            if ($item['producer'] !== '') {
                $producers[$item['producer']] = true;
            }
            foreach ($item['releaseMonths'] as $m) {
                if (isset($monthCount[$m])) {
                    $monthCount[$m]++;
                }
            }
            $classification = mb_strtolower($item['classification']);
            if ($classification === 'terbuka') {
                $classificationCounts['terbuka']++;
            } elseif ($classification === 'tertutup') {
                $classificationCounts['tertutup']++;
            } else {
                $classificationCounts['tidakDisebutkan']++;
            }
        }

        $monthDistribution = [];
        foreach (self::MONTH_NAMES as $idx => $name) {
            $monthDistribution[] = ['month' => $idx + 1, 'name' => $name, 'count' => $monthCount[$idx + 1] ?? 0];
        }

        return [
            'totalItems' => count($items),
            'totalProducers' => count($producers),
            'monthDistribution' => $monthDistribution,
            'classificationCounts' => $classificationCounts,
        ];
    }

    public static function getProducersList(): array
    {
        $map = [];
        foreach (self::allItems() as $item) {
            $p = $item['producer'] ?: 'Lainnya';
            $map[$p] = ($map[$p] ?? 0) + 1;
        }
        $list = [];
        foreach ($map as $name => $count) {
            $list[] = ['name' => $name, 'count' => $count];
        }
        usort($list, fn ($a, $b) => strcoll($a['name'], $b['name']));

        return $list;
    }

    public static function getPeriodicityList(): array
    {
        $map = [];
        foreach (self::allItems() as $item) {
            $p = $item['periodicity'] ?: '(Tidak Disebutkan)';
            $map[$p] = ($map[$p] ?? 0) + 1;
        }
        $list = [];
        foreach ($map as $name => $count) {
            $list[] = ['name' => $name, 'count' => $count];
        }
        usort($list, fn ($a, $b) => $b['count'] <=> $a['count']);

        return $list;
    }
}
