<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;

class DatasetController extends Controller
{
    public function show(string $slug)
    {
        $dataset = DatasetService::getDatasetBySlug($slug);
        if (! $dataset) {
            abort(404);
        }
        $regions = DatasetService::getRegions();
        $provinceCode = (string) config('portal.provinceCode');

        $regionNames = [];
        foreach ($regions as $r) {
            $regionNames[$r['code']] = $r['name'];
        }
        $kabKotaRegions = array_values(array_filter($regions, fn ($r) => $r['code'] !== $provinceCode));

        $view = match ($dataset['nature'] ?? 'STATISTICAL_TIMESERIES') {
            'DIRECTORY_CATALOG' => 'dataset.directory',
            'DOCUMENT_COLLECTION' => 'dataset.documents',
            default => 'dataset.show',
        };

        $initialCategory = count($dataset['categories'] ?? []) > 0 ? $dataset['categories'][0]['code'] : null;
        $narratives = [];
        if ($view === 'dataset.show') {
            $ctx = \App\Services\NarrativeService::buildAnalyticsContext($dataset, $initialCategory);
            foreach (['executive', 'public', 'journalist'] as $tone) {
                $narratives[$tone] = \App\Services\NarrativeService::generateRuleBasedNarrative($ctx, $tone);
            }
        }

        return view($view, [
            'dataset' => $dataset,
            'presentation' => $dataset['presentation'] ?? \App\Support\TablePresentation::resolve($dataset),
            'regions' => $regions,
            'kabKotaRegions' => $kabKotaRegions,
            'regionNames' => $regionNames,
            'svgPaths' => $view === 'dataset.show' ? \App\Services\SpatialService::svgPaths() : [],
            'narratives' => $narratives,
            'isMetadataOnly' => count($dataset['records'] ?? []) === 0,
            'hasProvisional' => count(array_filter($dataset['records'] ?? [], fn ($r) => ! empty($r['status']) && $r['status'] !== 'final')) > 0,
        ]);
    }
}
