<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;

class HomeController extends Controller
{
    public function index()
    {
        $catalog = DatasetService::getDatasetsForCatalog();
        $stats = DatasetService::getMacroStats();
        $topics = DatasetService::getTopics();

        $years = [];
        foreach ($catalog as $d) {
            foreach (($d['coverage_years'] ?? []) as $y) {
                if (is_numeric($y)) {
                    $years[] = (int) $y;
                }
            }
        }
        $coverageLabel = count($years) > 0
            ? 'Tersedia '.min($years).'–'.max($years)
            : 'Cakupan tahun menunggu data';

        $featuredDatasets = array_values(array_filter($catalog, fn ($d) => ! empty($d['is_featured'])));
        $sparklines = DatasetService::getFeaturedSparklines(array_map(fn ($d) => $d['id'], $featuredDatasets));

        return view('home', [
            'stats' => $stats,
            'topics' => $topics,
            'featuredDatasets' => $featuredDatasets,
            'sparklines' => $sparklines,
            'coverageLabel' => $coverageLabel,
        ]);
    }
}
