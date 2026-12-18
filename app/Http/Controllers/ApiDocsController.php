<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;

class ApiDocsController extends Controller
{
    public function index()
    {
        $datasets = DatasetService::getDatasetsForCatalog();
        $sample = $datasets[0] ?? null;
        $sampleSlug = $sample['slug'] ?? 'indeks-pembangunan-manusia-kalbar';

        return view('api-docs', [
            'sampleSlug' => $sampleSlug,
            'sampleTitle' => $sample['title'] ?? 'Dataset Contoh',
            'totalDatasets' => count($datasets),
        ]);
    }
}
