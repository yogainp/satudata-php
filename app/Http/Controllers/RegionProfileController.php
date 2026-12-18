<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;
use App\Services\SpatialService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RegionProfileController extends Controller
{
    public function index()
    {
        $provinceCode = (string) config('portal.provinceCode', '6100');
        $regions = DatasetService::getRegions();

        $indicatorCountByRegion = Cache::remember('regions.indicator_counts.v3', 3600, function () {
            $counts = [];
            foreach (DB::table('data_records')
                ->select('region_code', DB::raw('count(distinct dataset_id) as cnt'))
                ->groupBy('region_code')
                ->get() as $row) {
                $rc = (string) ($row->region_code ?? '');
                if ($rc !== '') {
                    $counts[$rc] = (int) $row->cnt;
                }
            }

            return $counts;
        });

        $kabKota = [];
        foreach ($regions as $reg) {
            $code = (string) $reg['code'];
            if ($code === $provinceCode) {
                continue;
            }
            $reg['indicator_count'] = $indicatorCountByRegion[$code] ?? 0;
            $kabKota[] = $reg;
        }

        return view('regions.index', [
            'regions' => $kabKota,
            'svgPaths' => SpatialService::svgPaths(),
            'totalDatasets' => count(DatasetService::metaRows()),
        ]);
    }

    public function show(string $code)
    {
        $profile = $this->buildProfile($code);
        if (! $profile) {
            abort(404);
        }

        return view('regions.show', $profile);
    }

    public function export(string $code): Response
    {
        $profile = $this->buildProfile($code);
        if (! $profile) {
            abort(404);
        }

        $region = $profile['region'];
        $headers = [
            'kode_bps',
            'nama_wilayah',
            'indikator',
            'topik',
            'produsen_data',
            'tahun',
            'nilai_wilayah',
            'satuan',
            'delta_yoy_persen',
            'nilai_provinsi_kalbar',
            'selisih_vs_provinsi_persen',
            'status_vs_provinsi',
        ];

        $lines = [implode(',', $headers)];
        foreach ($profile['indicators'] as $ind) {
            $row = [
                '"'.$region['code'].'"',
                '"'.$region['name'].'"',
                '"'.str_replace('"', '""', (string) $ind['title']).'"',
                '"'.str_replace('"', '""', (string) $ind['topic_name']).'"',
                '"'.str_replace('"', '""', (string) $ind['org_name']).'"',
                $ind['latest_year'],
                $ind['latest_value'],
                '"'.str_replace('"', '""', (string) $ind['unit']).'"',
                $ind['delta_yoy'] !== null ? round($ind['delta_yoy'], 2) : '',
                $ind['prov_value'] !== null ? $ind['prov_value'] : '',
                $ind['diff_pct'] !== null ? round($ind['diff_pct'], 2) : '',
                '"'.($ind['is_superior'] === null ? '-' : ($ind['is_superior'] ? 'Di Atas / Lebih Baik' : 'Perlu Perhatian')).'"',
            ];
            $lines[] = implode(',', $row);
        }

        $safeSlug = preg_replace('/[^a-z0-9]+/i', '_', strtolower((string) $region['name']));
        $csv = "\xEF\xBB\xBF".implode("\r\n", $lines);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="profil_'.$region['code'].'_'.$safeSlug.'.csv"',
        ]);
    }

    private function buildProfile(string $code): ?array
    {
        $provinceCode = (string) config('portal.provinceCode', '6100');
        $regions = DatasetService::getRegions();
        $region = null;
        $kabKota = [];

        foreach ($regions as $r) {
            if ((string) $r['code'] === $code) {
                $region = $r;
            }
            if ((string) $r['code'] !== $provinceCode) {
                $kabKota[] = $r;
            }
        }

        if (! $region) {
            return null;
        }

        return Cache::remember('regions.profile.v3.'.$code, 3600, function () use ($code, $provinceCode, $region, $kabKota) {
            $metaRows = DatasetService::metaRows();
            $qualityMap = DatasetService::qualityMap();

            $targetRegions = array_values(array_unique([$code, $provinceCode]));
            $rawRecords = DB::table('data_records')
                ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
                ->whereIn('data_records.region_code', $targetRegions)
                ->select(
                    'data_records.dataset_id',
                    'data_records.region_code',
                    'data_records.year',
                    'data_records.value',
                    'data_records.status',
                    'categories.code as category_code_join'
                )
                ->orderBy('data_records.year')
                ->orderBy('data_records.id')
                ->get();

            $recordsByDataset = [];
            foreach ($rawRecords as $r) {
                $recordsByDataset[(string) $r->dataset_id][] = (array) $r;
            }

            $indicators = [];
            $topicsMap = [];
            $superiorCount = 0;
            $comparedCount = 0;
            $maxYearOverall = null;

            foreach ($metaRows as $d) {
                $records = $recordsByDataset[(string) $d['id']] ?? [];
                if (count($records) === 0) {
                    continue;
                }

                $defaultCatCode = ! empty($d['categories'][0]['code']) ? (string) $d['categories'][0]['code'] : null;

                $regByYear = [];
                $provByYear = [];
                foreach ($records as $r) {
                    if (! empty($d['has_categories']) && $defaultCatCode !== null) {
                        $rcat = (string) ($r['category_code_join'] ?? $r['category_code'] ?? '');
                        if ($rcat !== '' && $rcat !== $defaultCatCode) {
                            continue;
                        }
                    }
                    $yr = (int) $r['year'];
                    $val = (float) $r['value'];
                    if ((string) $r['region_code'] === $code) {
                        $regByYear[$yr] = ['value' => $val, 'status' => $r['status'] ?? 'final'];
                    } elseif ((string) $r['region_code'] === $provinceCode) {
                        $provByYear[$yr] = $val;
                    }
                }

                if (count($regByYear) === 0) {
                    continue;
                }

                ksort($regByYear);
                $years = array_keys($regByYear);
                $latestYear = end($years);
                $latestVal = $regByYear[$latestYear]['value'];
                $latestStatus = $regByYear[$latestYear]['status'];
                $prevYear = count($years) >= 2 ? $years[count($years) - 2] : null;
                $prevVal = $prevYear !== null ? $regByYear[$prevYear]['value'] : null;
                $deltaYoY = ($prevVal !== null && $prevVal != 0.0) ? (($latestVal - $prevVal) / abs($prevVal)) * 100 : null;

                if ($maxYearOverall === null || $latestYear > $maxYearOverall) {
                    $maxYearOverall = $latestYear;
                }

                $provVal = $provByYear[$latestYear] ?? null;
                $diffPct = ($provVal !== null && $provVal != 0.0) ? (($latestVal - $provVal) / abs($provVal)) * 100 : null;

                $polarity = (string) ($d['polarity'] ?? 'positive');
                $isSuperior = null;
                if ($provVal !== null && $code !== $provinceCode) {
                    $comparedCount++;
                    if ($polarity === 'negative') {
                        $isSuperior = $latestVal <= $provVal;
                    } elseif ($polarity === 'positive') {
                        $isSuperior = $latestVal >= $provVal;
                    }
                    if ($isSuperior === true) {
                        $superiorCount++;
                    }
                }

                $topicSlug = (string) ($d['topic']['slug'] ?? 'umum');
                $topicName = (string) ($d['topic']['name'] ?? 'Umum');
                $topicsMap[$topicSlug] = $topicName;

                $quality = ! empty($d['indicator_id']) ? ($qualityMap[(string) $d['indicator_id']] ?? null) : null;

                $indicators[] = [
                    'slug' => $d['slug'],
                    'title' => $d['title'],
                    'unit' => $d['unit'] ?? '-',
                    'polarity' => $polarity,
                    'topic_slug' => $topicSlug,
                    'topic_name' => $topicName,
                    'org_name' => $d['organization']['name'] ?? '-',
                    'latest_year' => $latestYear,
                    'latest_value' => $latestVal,
                    'is_provisional' => $latestStatus !== 'final',
                    'delta_yoy' => $deltaYoY,
                    'prov_value' => $provVal,
                    'diff_pct' => $diffPct,
                    'is_superior' => $isSuperior,
                    'quality_tier' => $quality['tier'] ?? null,
                    'year_span' => count($years),
                ];
            }

            usort($indicators, fn ($a, $b) => strcmp($a['topic_name'].$a['title'], $b['topic_name'].$b['title']));
            asort($topicsMap);

            return [
                'region' => $region,
                'allRegions' => $kabKota,
                'indicators' => $indicators,
                'topics' => $topicsMap,
                'stats' => [
                    'totalIndicators' => count($indicators),
                    'superiorCount' => $superiorCount,
                    'comparedCount' => $comparedCount,
                    'latestYear' => $maxYearOverall,
                ],
            ];
        });
    }
}
