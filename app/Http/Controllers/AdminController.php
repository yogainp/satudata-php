<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\DatasetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $officer = AuthService::current();
        $rawTab = (string) $request->query('tab', 'overview');
        $validTabs = ['overview', 'datasets', 'ingestion', 'topics', 'logs'];
        $currentTab = in_array($rawTab, $validTabs, true) ? $rawTab : 'overview';

        $catalog = DatasetService::getDatasetsForCatalog();
        $stats = DatasetService::getMacroStats();
        $topics = DatasetService::getTopics();
        $organizations = DatasetService::getOrganizations();
        $regions = array_values(array_filter(DatasetService::getRegions(), fn ($r) => $r['code'] !== (string) config('portal.provinceCode')));
        $province = array_values(array_filter(DatasetService::getRegions(), fn ($r) => $r['code'] === (string) config('portal.provinceCode')));

        $importLogs = DB::table('import_logs')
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

        $catalogStats = DatasetService::catalogStats();
        $adminDatasets = [];
        foreach (DatasetService::metaRows() as $m) {
            $stat = $catalogStats[(string) $m['id']] ?? null;
            $latestValue = $stat['latest_value'] ?? null;
            $prevValue = $stat['previous_value'] ?? null;
            $deltaYoY = ($prevValue !== null && $prevValue != 0.0 && $latestValue !== null)
                ? (($latestValue - $prevValue) / abs($prevValue)) * 100
                : 0.0;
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
                'nature' => $m['nature'] ?? 'STATISTICAL_TIMESERIES',
                'is_featured' => (bool) $m['is_featured'],
                'has_categories' => (bool) $m['has_categories'],
                'records_count' => $stat['records_count'] ?? 0,
                'updated_at' => $m['updated_at'] ?? null,
                'latestRecord' => ($stat && $stat['latest_year']) ? ['year' => $stat['latest_year'], 'value' => $latestValue] : null,
                'deltaYoY' => $deltaYoY,
                'organization' => ['id' => (string) ($m['organization']['id'] ?? ''), 'name' => $m['organization']['name'] ?? '-', 'slug' => $m['organization']['slug'] ?? '-'],
                'topic' => ['id' => (string) ($m['topic']['id'] ?? ''), 'name' => $m['topic']['name'] ?? '-', 'slug' => $m['topic']['slug'] ?? '-'],
                'categories' => array_map(fn ($c) => ['code' => $c['code'], 'name' => $c['name']], $m['categories'] ?? []),
                'metadataSDI' => $m['metadataSDI'] ?? null,
                'presentation' => $presResolved,
            ];
        }

        $allRegions = array_merge($province, $regions);

        $minYear = DB::table('data_records')->min('year');
        $maxYear = DB::table('data_records')->max('year');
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
