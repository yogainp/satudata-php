<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\DatasetService;
use App\Services\SpatialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogApiController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $topicFilter = strtolower((string) $request->query('topic', ''));
        $orgFilter = strtolower((string) $request->query('org', ''));
        $limitParam = $request->query('limit');
        $limit = $limitParam ? max(1, min(50, (int) $limitParam)) : 10;

        $headers = [
            'Cache-Control' => 'public, max-age=60, s-maxage=60, stale-while-revalidate=300',
            'Access-Control-Allow-Origin' => '*',
        ];

        try {
            $rows = DB::select(
                'select id, rank from public.search_datasets(?, ?, ?, ?, ?)',
                [$q !== '' ? $q : null, $topicFilter !== '' ? $topicFilter : null, $orgFilter !== '' ? $orgFilter : null, 200, 0]
            );
            $items = DatasetService::getDatasetsForSearch();
            $byId = [];
            foreach ($items as $item) {
                $byId[(string) $item['id']] = $item;
            }
            $maxRank = 0.0001;
            $matched = [];
            foreach ($rows as $row) {
                $d = $byId[(string) $row->id] ?? null;
                if (! $d) {
                    continue;
                }
                $matched[] = ['dataset' => $d, 'rank' => (float) $row->rank];
                $maxRank = max($maxRank, (float) $row->rank);
            }
            $results = [];
            foreach (array_slice($matched, 0, $limit) as $entry) {
                $results[] = self::toMatchResult($entry['dataset'], round($entry['rank'] / $maxRank, 2), [$q !== '' ? 'fts' : 'all']);
            }
            if ($q === '' || count($results) > 0) {
                return response()->json([
                    'status' => 'success',
                    'query' => $q,
                    'total' => count($results),
                    'results' => $results,
                    'engine' => 'fts',
                ], 200, $headers);
            }
            // Tidak ada hasil FTS pada katalog → coba fallback in-memory di bawah.
        } catch (\Throwable $e) {
            report($e);
        }

        // Fallback in-memory (skor relevansi port calculateRelevanceScore)
        $all = DatasetService::getDatasetsForSearch();
        $filtered = array_values(array_filter($all, function ($d) use ($topicFilter, $orgFilter) {
            if ($topicFilter !== '' && strtolower($d['topic']['slug']) !== $topicFilter) {
                return false;
            }
            if ($orgFilter !== '' && strtolower($d['organization']['slug']) !== $orgFilter) {
                return false;
            }

            return true;
        }));

        if ($q === '') {
            $results = array_map(fn ($d) => self::toMatchResult($d, 1.0, ['all']), array_slice($filtered, 0, $limit));

            return response()->json(['status' => 'success', 'query' => '', 'total' => count($results), 'results' => $results], 200, $headers);
        }

        $tokens = preg_split('/\s+/', strtolower($q)) ?: [];
        $tokens = array_values(array_filter($tokens));
        $scored = [];
        foreach ($filtered as $d) {
            $score = 0.0;
            $matched = [];
            $title = strtolower($d['title']);
            $desc = strtolower((string) $d['description']);
            $org = strtolower($d['organization']['name']);
            $topic = strtolower($d['topic']['name']);
            $concept = strtolower((string) ($d['metadataSDI']['concept'] ?? ''));
            $def = strtolower((string) ($d['metadataSDI']['definition'] ?? ''));
            foreach ($tokens as $token) {
                if ($token === '') {
                    continue;
                }
                if (str_contains($title, $token)) {
                    $score += 1.0;
                    if (! in_array('title', $matched, true)) {
                        $matched[] = 'title';
                    }
                }
                if (str_contains($topic, $token)) {
                    $score += 0.8;
                    if (! in_array('topic', $matched, true)) {
                        $matched[] = 'topic';
                    }
                }
                if (str_contains($org, $token)) {
                    $score += 0.7;
                    if (! in_array('organization', $matched, true)) {
                        $matched[] = 'organization';
                    }
                }
                if (str_contains($desc, $token)) {
                    $score += 0.5;
                    if (! in_array('description', $matched, true)) {
                        $matched[] = 'description';
                    }
                }
                if (str_contains($concept, $token) || str_contains($def, $token)) {
                    $score += 0.4;
                    if (! in_array('metadataSDI', $matched, true)) {
                        $matched[] = 'metadataSDI';
                    }
                }
            }
            if (! empty($d['is_featured']) && $score > 0) {
                $score += 0.1;
            }
            if ($score > 0) {
                $scored[] = self::toMatchResult($d, round($score, 2), $matched);
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'total' => count($scored),
            'results' => array_slice($scored, 0, $limit),
        ], 200, $headers);
    }

    private static function toMatchResult(array $d, float $score, array $matchedFields): array
    {
        return [
            'id' => $d['id'],
            'slug' => $d['slug'],
            'title' => $d['title'],
            'description' => $d['description'],
            'score' => $score,
            'matchedFields' => $matchedFields,
            'organization' => ['name' => $d['organization']['name'], 'slug' => $d['organization']['slug']],
            'topic' => ['name' => $d['topic']['name'], 'slug' => $d['topic']['slug']],
            'unit' => $d['unit'],
            'frequency' => $d['frequency'],
            'polarity' => $d['polarity'],
            'latestYear' => $d['latestYear'],
            'latestValue' => $d['latestValue'],
            'hasSpatial' => $d['hasSpatial'],
            'hasCategories' => $d['has_categories'],
        ];
    }

    public function topics(Request $request)
    {
        if ($request->isMethod('post')) {
            $officer = AuthService::current();
            if (! $officer) {
                return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
            }
            if (! AuthService::canManageTopic($officer)) {
                return response()->json(['status' => 'forbidden', 'code' => 'ROLE_FORBIDDEN', 'message' => 'Peran ini tidak dapat mengelola topik.'], 403);
            }
            $body = $request->json()->all();
            $name = is_string($body['name'] ?? null) ? trim($body['name']) : '';
            $rawSlug = is_string($body['slug'] ?? null) && trim($body['slug']) !== ''
                ? trim($body['slug'])
                : strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name) ?? '', '-'));
            $slug = trim($rawSlug, '-');
            $description = is_string($body['description'] ?? null) ? trim($body['description']) : '';
            if ($name === '' || $slug === '' || ! preg_match('/^[a-z0-9-]+$/', $slug)) {
                return response()->json(['status' => 'error', 'message' => 'Nama dan slug wajib diisi; slug hanya huruf kecil, angka, dan tanda hubung.'], 400);
            }
            if (DB::table('topics')->where('slug', $slug)->exists()) {
                return response()->json(['status' => 'error', 'code' => 'SLUG_EXISTS', 'message' => 'Slug topik sudah digunakan.'], 409);
            }
            $record = [
                'id' => (string) Str::uuid(),
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'icon' => is_string($body['icon'] ?? null) ? $body['icon'] : 'folder',
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            try {
                DB::table('topics')->insert($record);
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['status' => 'error', 'message' => 'Gagal membuat topik.'], 500);
            }
            DatasetService::flushCache();

            return response()->json(['status' => 'success', 'data' => $record], 201);
        }

        try {
            $data = DatasetService::getTopics();

            return response()->json(['status' => 'success', 'data' => $data], 200, [
                'Cache-Control' => 'public, max-age=300, s-maxage=600, stale-while-revalidate=600',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 'error', 'message' => 'Gagal membaca topik.'], 500);
        }
    }

    public function organizations()
    {
        $orgs = DatasetService::getOrganizations();

        return response()->json(['status' => 'success', 'total' => count($orgs), 'data' => $orgs], 200, [
            'Cache-Control' => 'public, max-age=300, s-maxage=600, stale-while-revalidate=600',
        ]);
    }

    public function regions()
    {
        $regions = DatasetService::getRegions();

        return response()->json(['status' => 'success', 'total' => count($regions), 'data' => $regions], 200, [
            'Cache-Control' => 'public, max-age=3600, s-maxage=3600',
        ]);
    }

    public function geojson()
    {
        $geojson = SpatialService::generateBaseKalbarGeoJSON();

        return response(json_encode($geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/geo+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400, s-maxage=86400, stale-while-revalidate=43200',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
