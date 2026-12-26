<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $datasets = DatasetService::getDatasetsForCatalog();
        $topics = DatasetService::getTopics();
        $organizations = DatasetService::getOrganizations();

        $initialSearch = $request->input('q', $request->input('search', $request->input('kata_kunci', '')));
        $initialTopic = $request->input('topic', $request->input('topik', 'all'));
        $initialOrg = $request->input('opd', $request->input('instansi', 'all'));
        $initialFreq = $request->input('freq', $request->input('frekuensi', 'all'));
        $initialSort = $request->input('sort', $request->input('urutkan', 'updated'));
        $initialSpatial = $request->input('spatial', $request->input('spasial', 'all'));
        $initialCategory = $request->input('category', $request->input('kategori', 'all'));
        $initialYear = $request->input('year', $request->input('tahun', 'all'));

        // Payload ringan untuk Alpine (tanpa metadata berat yang tak dipakai filter kartu).
        $clientDatasets = array_map(fn ($d) => [
            'id' => $d['id'],
            'slug' => $d['slug'],
            'title' => $d['title'],
            'description' => \App\Support\Format::snippet((string) ($d['description'] ?? ''), 200),
            'unit' => $d['unit'],
            'frequency' => $d['frequency'],
            'polarity' => $d['polarity'],
            'nature' => $d['nature'],
            'has_categories' => $d['has_categories'],
            'is_featured' => $d['is_featured'],
            'organization' => ['name' => $d['organization']['name'], 'slug' => $d['organization']['slug']],
            'topic' => ['name' => $d['topic']['name'], 'slug' => $d['topic']['slug']],
            'coverage_years' => $d['coverage_years'],
            'has_spatial' => $d['has_spatial'],
            'has_provisional' => $d['has_provisional'],
            'records_count' => $d['records_count'],
            'latestRecord' => $d['latestRecord'] ? [
                'year' => $d['latestRecord']['year'],
                'value' => $d['latestRecord']['value'],
            ] : null,
            'deltaYoY' => $d['deltaYoY'],
            'quality' => $d['quality'] ? [
                'tier' => $d['quality']['tier'],
                'latest_year' => $d['quality']['latest_year'] ?? null,
            ] : null,
        ], $datasets);

        return view('catalog', [
            'clientDatasets' => $clientDatasets,
            'topics' => $topics,
            'organizations' => $organizations,
            'initialSearch' => (string) $initialSearch,
            'initialTopic' => (string) $initialTopic,
            'initialOrg' => (string) $initialOrg,
            'initialFreq' => (string) $initialFreq,
            'initialSort' => (string) $initialSort,
            'initialSpatial' => (string) $initialSpatial,
            'initialCategory' => (string) $initialCategory,
            'initialYear' => (string) $initialYear,
        ]);
    }
}
