<?php

namespace App\Support;

/**
 * Port dari src/lib/analytics/compute.ts (Phase 52 WS1).
 */
class AnalyticsCompute
{
    public static function selectAnalysisReadyIndicators(array $qualityRows): array
    {
        $result = [];
        foreach ($qualityRows as $row) {
            if (($row['tier'] ?? null) === 'A' || ($row['tier'] ?? null) === 'B') {
                $reasons = self::decodeJson($row['tier_reasons'] ?? []);
                $result[] = [
                    'slug' => (string) $row['slug'],
                    'indicatorId' => $row['indicator_id'] ?? null,
                    'tier' => $row['tier'],
                    'latestYear' => isset($row['latest_year']) ? (int) $row['latest_year'] : null,
                    'stale' => $row['tier'] === 'B',
                    'tierReasons' => is_array($reasons) ? $reasons : [],
                ];
            }
        }
        usort($result, fn ($a, $b) => strcmp($a['slug'], $b['slug']));

        return $result;
    }

    public static function decodeJson(mixed $value): mixed
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return $decoded ?? $value;
        }

        return $value;
    }

    public static function computeTrendSeries(array $records, array $options): array
    {
        $series = Aggregation::computeAggregatedSeries(
            $records,
            $options['method'] ?? null,
            [
                'provinceCode' => $options['provinceCode'] ?? config('portal.provinceCode'),
                'provinceName' => $options['provinceName'] ?? '',
            ]
        );

        return array_map(fn ($p) => [
            'year' => $p['year'],
            'value' => $p['value'],
            'reportedRegions' => $p['reportedRegions'],
            'source' => $p['source'],
        ], $series);
    }

    public static function computeYoY(array $series, array $options = []): array
    {
        $points = [];
        $sorted = $series;
        usort($sorted, fn ($a, $b) => $a['year'] <=> $b['year']);
        $count = count($sorted);

        for ($i = 1; $i < $count; $i++) {
            $prev = $sorted[$i - 1];
            $curr = $sorted[$i];
            if ((int) $curr['year'] !== (int) $prev['year'] + 1) {
                continue;
            }
            if ($prev['value'] === null || $curr['value'] === null) {
                continue;
            }
            $isPercentUnit = preg_match('/persen|%/i', (string) ($options['unit'] ?? '')) === 1;
            if ($isPercentUnit) {
                $delta = round((float) $curr['value'] - (float) $prev['value'], 2);
            } elseif ((float) $prev['value'] !== 0.0) {
                $delta = round((((float) $curr['value'] - (float) $prev['value']) / abs((float) $prev['value'])) * 100, 2);
            } else {
                $delta = null;
            }

            $isImprovement = null;
            if ($delta !== null && $delta != 0.0) {
                $polarity = $options['polarity'] ?? 'positive';
                $isImprovement = $polarity === 'negative' ? $delta < 0 : $delta > 0;
            }

            $points[] = [
                'year' => (int) $curr['year'],
                'previousYear' => (int) $prev['year'],
                'value' => (float) $curr['value'],
                'previousValue' => (float) $prev['value'],
                'deltaPercent' => $delta,
                'isImprovement' => $isImprovement,
            ];
        }

        return $points;
    }

    public static function computeRegionalGap(array $values, array $options = []): array
    {
        $provinceValue = $options['provinceValue'] ?? null;
        if (count($values) === 0) {
            return [
                'reportedRegions' => 0,
                'lowest' => null,
                'highest' => null,
                'gap' => null,
                'ratio' => null,
                'mean' => null,
                'provinceValue' => $provinceValue,
            ];
        }
        $sorted = $values;
        usort($sorted, fn ($a, $b) => $a['value'] <=> $b['value']);
        $lowest = $sorted[0];
        $highest = $sorted[count($sorted) - 1];
        $gap = round($highest['value'] - $lowest['value'], 2);
        $ratio = $lowest['value'] > 0 ? round($highest['value'] / $lowest['value'], 2) : null;
        $mean = round(array_reduce($values, fn ($s, $v) => $s + $v['value'], 0.0) / count($values), 2);

        return [
            'reportedRegions' => count($values),
            'lowest' => $lowest,
            'highest' => $highest,
            'gap' => $gap,
            'ratio' => $ratio,
            'mean' => $mean,
            'provinceValue' => $provinceValue,
        ];
    }

    public static function computeConcentrationShare(array $values): array
    {
        if (count($values) === 0) {
            return ['total' => 0, 'reportedRegions' => 0, 'rows' => [], 'top' => null, 'top3SharePct' => null];
        }
        $total = array_reduce($values, fn ($s, $v) => $s + $v['value'], 0.0);
        $rows = [];
        if ($total > 0) {
            $rows = array_map(fn ($v) => $v + ['sharePct' => round(($v['value'] / $total) * 100, 2)], $values);
            usort($rows, fn ($a, $b) => $b['sharePct'] <=> $a['sharePct']);
        }
        $top3 = array_reduce(array_slice($rows, 0, 3), fn ($s, $r) => $s + $r['sharePct'], 0.0);

        return [
            'total' => round($total, 2),
            'reportedRegions' => count($values),
            'rows' => $rows,
            'top' => $rows[0] ?? null,
            'top3SharePct' => $total > 0 ? round($top3, 2) : null,
        ];
    }

    public static function pairwiseCompleteCaseJoin(array $seriesA, array $seriesB): array
    {
        $mapB = [];
        foreach ($seriesB as $p) {
            $mapB[$p['year']] = $p['value'];
        }
        $years = [];
        $valuesA = [];
        $valuesB = [];
        usort($seriesA, fn ($a, $b) => $a['year'] <=> $b['year']);
        foreach ($seriesA as $point) {
            if ($point['value'] === null) {
                continue;
            }
            $bValue = $mapB[$point['year']] ?? null;
            if ($bValue === null) {
                continue;
            }
            $years[] = $point['year'];
            $valuesA[] = $point['value'];
            $valuesB[] = $bValue;
        }
        if (count($years) < 2) {
            throw new \RuntimeException('Complete-case join hanya '.count($years).' titik (<2) — analisis lintas-indikator ditolak, bukan dirender dengan angka minim.');
        }

        return ['years' => $years, 'valuesA' => $valuesA, 'valuesB' => $valuesB];
    }

    public static function splitByScope(array $records, string $provinceCode): array
    {
        return [
            'provinceRecords' => array_values(array_filter($records, fn ($r) => ($r['region_code'] ?? null) === $provinceCode)),
            'regionRecords' => array_values(array_filter($records, fn ($r) => ($r['region_code'] ?? null) !== $provinceCode)),
        ];
    }

    public static function hasRegionLevelRecords(array $records, string $provinceCode): bool
    {
        foreach ($records as $r) {
            if (($r['region_code'] ?? null) !== $provinceCode) {
                return true;
            }
        }

        return false;
    }

    public static function groupRegionValuesByYear(array $records, callable $regionNameFor): array
    {
        $byYear = [];
        foreach ($records as $r) {
            $value = (float) ($r['value'] ?? 0);
            if (is_nan($value)) {
                continue;
            }
            $year = (int) $r['year'];
            $byYear[$year][] = [
                'regionCode' => (string) $r['region_code'],
                'regionName' => $r['region_name'] ?? $regionNameFor((string) $r['region_code']),
                'value' => $value,
            ];
        }

        return $byYear;
    }
}
