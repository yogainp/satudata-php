<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CkanTransformer;
use App\Services\DatasetService;
use Illuminate\Http\Request;

class CkanController extends Controller
{
    public function packageSearch(Request $request)
    {
        $baseUrl = $request->getSchemeAndHttpHost();
        $q = $request->query('q') ?: null;
        $fq = $request->query('fq') ?: null;
        $rows = (int) ($request->query('rows') ?? 10);
        $rows = max(1, min(100, $rows ?: 10));
        $start = max(0, (int) ($request->query('start') ?? 0));

        $orgSlug = null;
        $topicSlug = null;
        if ($fq) {
            if (preg_match('/organization:([a-zA-Z0-9_-]+)/', $fq, $m)) {
                $orgSlug = $m[1];
            }
            if (preg_match('/groups?:([a-zA-Z0-9_-]+)/', $fq, $m)) {
                $topicSlug = $m[1];
            }
        }

        $all = DatasetService::getDatasetsForSummary(['query' => $q, 'orgSlug' => $orgSlug, 'topicSlug' => $topicSlug]);
        $paginated = array_slice($all, $start, $rows);
        $packages = array_map(fn ($d) => CkanTransformer::transformToCKANPackage($d, $baseUrl), $paginated);

        return response()->json([
            'help' => $baseUrl.'/api/3/action/package_search',
            'success' => true,
            'result' => [
                'count' => count($all),
                'sort' => $request->query('sort') ?: 'score desc, metadata_modified desc',
                'facets' => new \stdClass,
                'results' => $packages,
                'search_facets' => new \stdClass,
            ],
        ], 200, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=60, s-maxage=300, stale-while-revalidate=600',
        ]);
    }

    private function resolveDataset(string $idOrSlug): ?array
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $idOrSlug)) {
            $slug = DatasetService::getDatasetSlugById($idOrSlug);

            return $slug ? DatasetService::getDatasetBySlug($slug) : null;
        }

        return DatasetService::getDatasetBySlug($idOrSlug);
    }

    public function packageShow(Request $request)
    {
        $baseUrl = $request->getSchemeAndHttpHost();
        $help = $baseUrl.'/api/3/action/package_show';
        $headers = ['Access-Control-Allow-Origin' => '*'];

        $idOrSlug = $request->query('id');
        if ($request->isMethod('post')) {
            $body = $request->json()->all();
            $value = $body['id'] ?? $body['name'] ?? null;
            $idOrSlug = is_string($value) ? trim($value) : null;
        }
        $idOrSlug = is_string($idOrSlug) ? trim($idOrSlug) : null;

        if (! $idOrSlug) {
            return response()->json([
                'help' => $help,
                'success' => false,
                'error' => ['message' => "Parameter 'id' is required", '__type' => 'Validation Error'],
            ], 400, $headers);
        }

        $dataset = $this->resolveDataset($idOrSlug);
        if (! $dataset) {
            return response()->json([
                'help' => $help,
                'success' => false,
                'error' => ['message' => 'Not found', '__type' => 'Not Found Error'],
            ], 404, $headers);
        }

        return response()->json([
            'help' => $help,
            'success' => true,
            'result' => CkanTransformer::transformToCKANPackage($dataset, $baseUrl),
        ], 200, $headers);
    }
}
