<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\DatasetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $officer = AuthService::current();
        $rawTab = (string) $request->query('tab', 'overview');
        $validTabs = ['overview', 'datasets', 'ingestion', 'topics', 'logs'];
        $currentTab = in_array($rawTab, $validTabs, true) ? $rawTab : 'overview';

        $stats = DatasetService::getMacroStats();
        $topics = DatasetService::getTopics();
        $organizations = DatasetService::getOrganizations();
        $provinceCode = (string) config('portal.provinceCode');
        $rawRegions = DatasetService::getRegions();
        $regions = array_values(array_filter($rawRegions, fn ($r) => $r['code'] !== $provinceCode));
        $province = array_values(array_filter($rawRegions, fn ($r) => $r['code'] === $provinceCode));

        $importLogs = Cache::remember('admin.import_logs.v1', 3600, function () {
            return DB::table('import_logs')
                ->leftJoin('datasets', 'datasets.id', '=', 'import_logs.dataset_id')
                ->select('import_logs.*', 'datasets.title as dataset_title')
                ->orderByDesc('import_logs.created_at')
                ->limit(500)
                ->get()
                ->map(function ($row) {
                    $r = (array) $row;
                    $r['uploaded_at'] = $r['created_at'] ?? null;
                    $r['uploaded_by'] = $r['uploaded_by'] ?? '-';

                    return $r;
                })
                ->all();
        });

        $catalogStats = DatasetService::catalogStats();
        $adminDatasets = [];
        $minYear = null;
        $maxYear = null;
        foreach ($catalogStats as $cs) {
            foreach (($cs['coverage_years'] ?? []) as $yr) {
                if (is_numeric($yr)) {
                    $y = (int) $yr;
                    if ($minYear === null || $y < $minYear) {
                        $minYear = $y;
                    }
                    if ($maxYear === null || $y > $maxYear) {
                        $maxYear = $y;
                    }
                }
            }
        }
        foreach (DatasetService::metaRows() as $m) {
            $stat = $catalogStats[(string) $m['id']] ?? null;
            $rawPres = $m['presentation_config'] ?? null;
            if (is_string($rawPres) && $rawPres !== '') {
                $rawPres = json_decode($rawPres, true);
            }
            $presResolved = \App\Support\TablePresentation::resolve([
                'has_categories' => (bool) $m['has_categories'],
                'categories' => $m['categories'] ?? [],
                'has_spatial' => (bool) ($stat['has_spatial'] ?? true),
                'presentation_config' => is_array($rawPres) ? $rawPres : null,
            ]);
            $adminDatasets[] = [
                'id' => (string) $m['id'],
                'slug' => $m['slug'],
                'title' => \App\Support\Format::cleanTitle((string) $m['title']),
                'description' => $m['description'],
                'unit' => $m['unit'],
                'frequency' => $m['frequency'],
                'polarity' => $m['polarity'],
                'is_featured' => (bool) $m['is_featured'],
                'records_count' => $stat['records_count'] ?? 0,
                'organization' => ['id' => (string) ($m['organization']['id'] ?? ''), 'name' => $m['organization']['name'] ?? '-', 'slug' => $m['organization']['slug'] ?? '-'],
                'topic' => ['id' => (string) ($m['topic']['id'] ?? ''), 'name' => $m['topic']['name'] ?? '-', 'slug' => $m['topic']['slug'] ?? '-'],
                'categories' => array_map(fn ($c) => ['code' => $c['code'], 'name' => $c['name']], $m['categories'] ?? []),
                'presentation' => $presResolved,
            ];
        }

        $allRegions = array_merge($province, $regions);

        $periodLabel = ($minYear && $maxYear) ? "Periode Data {$minYear}–{$maxYear}" : 'Periode Data menunggu record';

        return view('admin.index', [
            'periodLabel' => $periodLabel,
            'officer' => $officer,
            'canCurate' => $officer ? AuthService::canCurate($officer) : false,
            'currentTab' => $currentTab,
            'stats' => $stats,
            'topics' => $topics,
            'organizations' => $organizations,
            'adminDatasets' => $adminDatasets,
            'allDatasetsCount' => $stats['totalIndicators'],
            'regions' => $allRegions,
            'importLogs' => $importLogs,
        ]);
    }
}
