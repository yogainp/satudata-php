<?php

namespace App\Support;

/**
 * Port dari src/lib/aggregation.ts (Phase 41B / 52).
 * Seluruh fungsi murni atas array record (snake_case).
 */
class Aggregation
{
    public static function periodKey(array $record): string
    {
        return ($record['year'] ?? '').'|'.($record['period_type'] ?? 'tahunan').'|'.($record['period_value'] ?? '');
    }

    public static function comparePeriod(array $a, array $b): int
    {
        $yearA = (int) ($a['year'] ?? 0);
        $yearB = (int) ($b['year'] ?? 0);
        if ($yearA !== $yearB) {
            return $yearA <=> $yearB;
        }
        $annualA = (($a['period_type'] ?? 'tahunan') === 'tahunan') ? 1 : 0;
        $annualB = (($b['period_type'] ?? 'tahunan') === 'tahunan') ? 1 : 0;
        if ($annualA !== $annualB) {
            return $annualA <=> $annualB;
        }

        return ((int) ($a['period_value'] ?? 0)) <=> ((int) ($b['period_value'] ?? 0));
    }

    private static function pickProvinceHeadline(array $records, array $context): array
    {
        $provinceCode = $context['provinceCode'] ?? config('portal.provinceCode');
        $rows = array_values(array_filter($records, function (array $r) use ($provinceCode) {
            $cat = $r['category_code'] ?? null;

            return ($r['region_code'] ?? null) === $provinceCode && (! $cat || $cat === 'P0');
        }));
        usort($rows, [self::class, 'comparePeriod']);

        return $rows;
    }

    private static function findProvinceForPeriod(array $records, array $context, string $key): ?array
    {
        $provinceCode = $context['provinceCode'] ?? config('portal.provinceCode');
        foreach ($records as $record) {
            if (($record['region_code'] ?? null) === $provinceCode && empty($record['category_code']) && self::periodKey($record) === $key) {
                return $record;
            }
        }

        return null;
    }

    private static function buildSyntheticRecord(array $base, string $key, float $value, array $context, string $idPrefix): array
    {
        return [
            'id' => $idPrefix.'-'.$key,
            'dataset_id' => $base['dataset_id'] ?? null,
            'region_code' => $context['provinceCode'] ?? config('portal.provinceCode'),
            'region_name' => $context['provinceName'] ?? config('portal.provinceName'),
            'category_id' => null,
            'year' => (int) ($base['year'] ?? 0),
            'period_type' => $base['period_type'] ?? 'tahunan',
            'period_value' => $base['period_value'] ?? null,
            'period_label' => $base['period_label'] ?? (string) ($base['year'] ?? ''),
            'value' => round($value, 2),
            'status' => 'final',
            'note' => null,
        ];
    }

    private static function computeSum(array $records, array $context): array
    {
        $rows = array_values(array_filter($records, fn (array $r) => empty($r['category_code'])));
        if (count($rows) === 0) {
            return [];
        }

        $byPeriod = [];
        foreach ($rows as $record) {
            $byPeriod[self::periodKey($record)][] = $record;
        }

        $periods = [];
        foreach ($byPeriod as $key => $group) {
            $periods[] = ['key' => $key, 'group' => $group, 'sort' => $group[0]];
        }
        usort($periods, fn ($a, $b) => self::comparePeriod($a['sort'], $b['sort']));

        $provinceCode = $context['provinceCode'] ?? config('portal.provinceCode');
        $build = function (?array $entry) use ($rows, $context, $provinceCode) {
            if (! $entry) {
                return null;
            }
            $province = self::findProvinceForPeriod($rows, $context, $entry['key']);
            if ($province) {
                return $province;
            }
            $kabkota = array_values(array_filter($entry['group'], fn ($r) => ($r['region_code'] ?? null) !== $provinceCode));
            if (count($kabkota) === 0) {
                return null;
            }
            $total = array_reduce($kabkota, fn ($sum, $r) => $sum + (float) $r['value'], 0.0);

            return self::buildSyntheticRecord($entry['group'][0], $entry['key'], $total, $context, 'agg-sum');
        };

        $count = count($periods);

        return [
            'latestRecord' => $build($periods[$count - 1] ?? null),
            'previousRecord' => $build($periods[$count - 2] ?? null),
        ];
    }

    private static function computeMean(array $records, array $context): array
    {
        $provinceCode = $context['provinceCode'] ?? config('portal.provinceCode');
        $rows = array_values(array_filter($records, fn ($r) => ($r['region_code'] ?? null) !== $provinceCode && empty($r['category_code'])));
        if (count($rows) === 0) {
            return [];
        }

        $byPeriod = [];
        foreach ($rows as $record) {
            $byPeriod[self::periodKey($record)][] = $record;
        }
        $periods = [];
        foreach ($byPeriod as $key => $group) {
            $periods[] = ['key' => $key, 'group' => $group, 'sort' => $group[0]];
        }
        usort($periods, fn ($a, $b) => self::comparePeriod($a['sort'], $b['sort']));

        $build = function (?array $entry) use ($context) {
            if (! $entry) {
                return null;
            }
            $total = array_reduce($entry['group'], fn ($sum, $r) => $sum + (float) $r['value'], 0.0);
            $avg = $total / count($entry['group']);

            return self::buildSyntheticRecord($entry['group'][0], $entry['key'], $avg, $context, 'agg-mean');
        };

        $count = count($periods);

        return [
            'latestRecord' => $build($periods[$count - 1] ?? null),
            'previousRecord' => $build($periods[$count - 2] ?? null),
        ];
    }

    public static function computeAggregatedMetrics(array $records, string $unit, ?string $method, array $context): array
    {
        if (count($records) === 0) {
            return [];
        }
        $aggregation = $method ?: 'none';
        $latestRecord = null;
        $previousRecord = null;

        if ($aggregation === 'sum') {
            $res = self::computeSum($records, $context);
            $latestRecord = $res['latestRecord'] ?? null;
            $previousRecord = $res['previousRecord'] ?? null;
        } elseif ($aggregation === 'mean') {
            $res = self::computeMean($records, $context);
            $latestRecord = $res['latestRecord'] ?? null;
            $previousRecord = $res['previousRecord'] ?? null;
        } else {
            // province_only, weighted_mean, none, metadata_only, null
            $province = self::pickProvinceHeadline($records, $context);
            $count = count($province);
            $latestRecord = $province[$count - 1] ?? null;
            $previousRecord = $province[$count - 2] ?? null;
        }

        $deltaYoY = null;
        if ($latestRecord && $previousRecord && (float) $previousRecord['value'] !== 0.0) {
            $latest = (float) $latestRecord['value'];
            $prev = (float) $previousRecord['value'];
            if ($unit !== '' && str_contains($unit, '%')) {
                $deltaYoY = round($latest - $prev, 2);
            } else {
                $deltaYoY = round((($latest - $prev) / $prev) * 100, 2);
            }
        }

        return [
            'latestRecord' => $latestRecord,
            'previousRecord' => $previousRecord,
            'deltaYoY' => $deltaYoY,
        ];
    }

    public static function computeCategoryMetrics(array $records, string $unit, ?string $method, array $context, string $categoryCode): array
    {
        $scoped = [];
        foreach ($records as $record) {
            if (($record['category_code'] ?? null) === $categoryCode || ($record['category_id'] ?? null) === $categoryCode) {
                $r = $record;
                $r['category_code'] = null;
                $scoped[] = $r;
            }
        }

        return self::computeAggregatedMetrics($scoped, $unit, $method, $context);
    }

    /**
     * Deret agregat per tahun — tahun kosong tetap null (gap jujur).
     *
     * @return array<int, array{year:int,value:float|null,reportedRegions:int|null,source:string|null}>
     */
    public static function computeAggregatedSeries(array $records, ?string $method, array $context): array
    {
        if (count($records) === 0) {
            return [];
        }
        $aggregation = $method ?: 'none';
        $rows = array_values(array_filter($records, fn ($r) => empty($r['category_code'])));
        if (count($rows) === 0) {
            return [];
        }

        $byYear = [];
        foreach ($rows as $record) {
            $byYear[(int) $record['year']][] = $record;
        }
        $presentYears = array_keys($byYear);
        sort($presentYears);
        if (count($presentYears) === 0) {
            return [];
        }
        $provinceCode = $context['provinceCode'] ?? config('portal.provinceCode');
        $points = [];
        $firstYear = $presentYears[0];
        $lastYear = $presentYears[count($presentYears) - 1];

        for ($year = $firstYear; $year <= $lastYear; $year++) {
            $group = $byYear[$year] ?? [];
            $province = null;
            foreach ($group as $r) {
                if (($r['region_code'] ?? null) === $provinceCode) {
                    $province = $r;
                    break;
                }
            }
            $kabkota = array_values(array_filter($group, fn ($r) => ($r['region_code'] ?? null) !== $provinceCode));

            if ($aggregation === 'sum') {
                if ($province) {
                    $points[] = ['year' => $year, 'value' => (float) $province['value'], 'reportedRegions' => null, 'source' => 'provinsi'];
                } elseif (count($kabkota) > 0) {
                    $total = array_reduce($kabkota, fn ($sum, $r) => $sum + (float) $r['value'], 0.0);
                    $points[] = ['year' => $year, 'value' => round($total, 2), 'reportedRegions' => count($kabkota), 'source' => 'kabkota'];
                } else {
                    $points[] = ['year' => $year, 'value' => null, 'reportedRegions' => null, 'source' => null];
                }
            } elseif ($aggregation === 'mean') {
                if (count($kabkota) > 0) {
                    $total = array_reduce($kabkota, fn ($sum, $r) => $sum + (float) $r['value'], 0.0);
                    $points[] = ['year' => $year, 'value' => round($total / count($kabkota), 2), 'reportedRegions' => count($kabkota), 'source' => 'kabkota'];
                } else {
                    $points[] = ['year' => $year, 'value' => null, 'reportedRegions' => null, 'source' => null];
                }
            } else {
                $points[] = $province
                    ? ['year' => $year, 'value' => (float) $province['value'], 'reportedRegions' => null, 'source' => 'provinsi']
                    : ['year' => $year, 'value' => null, 'reportedRegions' => null, 'source' => null];
            }
        }

        return $points;
    }
}
