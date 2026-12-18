<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\DatasetService;
use App\Services\ExportService;
use App\Services\SpatialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DatasetApiController extends Controller
{
    public function index(Request $request)
    {
        $datasets = DatasetService::getDatasetsForSummary([
            'query' => $request->query('q') ?: null,
            'topicSlug' => $request->query('topic') ?: null,
            'frequency' => $request->query('frequency') ?: null,
        ]);

        return response()->json([
            'status' => 'success',
            'total' => count($datasets),
            'data' => array_map(fn ($d) => [
                'id' => $d['id'],
                'title' => $d['title'],
                'slug' => $d['slug'],
                'description' => $d['description'],
                'unit' => $d['unit'],
                'frequency' => $d['frequency'],
                'polarity' => $d['polarity'],
                'organization' => $d['organization']['name'] ?? '-',
                'topic' => $d['topic']['name'] ?? '-',
                'data_status' => $d['data_status'] ?? (str_starts_with((string) $d['slug'], 'indikator-') ? 'verified' : 'provisional'),
                'latest_value' => $d['latestRecord']['value'] ?? null,
                'delta_yoy' => $d['deltaYoY'] ?? null,
                'aggregation_method' => $d['aggregation_method'] ?? null,
                'api_url' => '/api/v1/datasets/'.$d['slug'],
            ], $datasets),
        ], 200, [
            'Cache-Control' => 'public, max-age=60, s-maxage=300, stale-while-revalidate=600',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function show(string $slug)
    {
        $dataset = DatasetService::getDatasetBySlug($slug);
        if (! $dataset) {
            return response()->json(['status' => 'error', 'message' => 'Dataset tidak ditemukan'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $dataset['id'],
                'title' => $dataset['title'],
                'slug' => $dataset['slug'],
                'description' => $dataset['description'],
                'unit' => $dataset['unit'],
                'frequency' => $dataset['frequency'],
                'polarity' => $dataset['polarity'],
                'aggregation_method' => $dataset['aggregation_method'] ?? null,
                'organization' => $dataset['organization'],
                'topic' => $dataset['topic'],
                'metadata_sdi' => $dataset['metadataSDI'],
                'insight' => $dataset['insight'],
                'records' => $dataset['records'],
            ],
        ], 200, [
            'Cache-Control' => 'public, max-age=60, s-maxage=300, stale-while-revalidate=600',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function export(Request $request, string $slug)
    {
        $format = strtolower((string) ($request->query('format') ?: 'csv'));
        $yearParam = $request->query('year');
        $targetYear = $yearParam !== null ? (int) $yearParam : null;
        $dataset = DatasetService::getDatasetBySlug($slug);
        if (! $dataset) {
            return response()->json(['status' => 'error', 'message' => 'Dataset tidak ditemukan'], 404);
        }
        $records = $dataset['records'] ?? [];
        if (count($records) === 0) {
            return response()->json([
                'status' => 'error',
                'code' => 'METADATA_ONLY',
                'message' => 'Dataset ini hanya metadata; tidak ada data mentah untuk diunduh.',
            ], 403);
        }
        $safeFilename = $dataset['slug'].'_tidy_data';

        if ($format === 'xlsx-matrix') {
            $content = ExportService::generateMatrixXLSXBuffer($dataset, $records, DatasetService::getRegions());

            return response($content, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$dataset['slug'].'_tabel_statistik.xlsx"',
            ]);
        }
        if ($format === 'xlsx') {
            $content = ExportService::generateXLSXBuffer($dataset, $records);

            return response($content, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$safeFilename.'.xlsx"',
            ]);
        }
        if ($format === 'geojson') {
            $geojson = SpatialService::generateDatasetGeoJSON($dataset, $records, $targetYear);

            return response(json_encode($geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 200, [
                'Content-Type' => 'application/geo+json; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="'.$dataset['slug'].'_spatial_'.$geojson['metadata']['year'].'.geojson"',
            ]);
        }

        if ($format === 'json') {
            $payload = [
                'dataset' => [
                    'slug' => $dataset['slug'],
                    'title' => $dataset['title'],
                    'description' => $dataset['description'],
                    'unit' => $dataset['unit'],
                    'frequency' => $dataset['frequency'],
                    'polarity' => $dataset['polarity'],
                    'organization' => $dataset['organization']['name'] ?? '-',
                    'topic' => $dataset['topic']['name'] ?? '-',
                    'metadata_sdi' => $dataset['metadataSDI'] ?? null,
                ],
                'exported_at' => now()->toIso8601String(),
                'total_records' => count($records),
                'records' => array_values($records),
            ];

            return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="'.$safeFilename.'.json"',
            ]);
        }

        $csv = ExportService::generateCSVContent($dataset, $records);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'.csv"',
        ]);
    }

    public function featuredIndex()
    {
        return response()->json([
            'status' => 'success',
            'data' => DatasetService::getFeaturedSummary(),
        ], 200, [
            'Cache-Control' => 'public, max-age=60, s-maxage=300, stale-while-revalidate=600',
        ]);
    }

    public function featuredStore(Request $request)
    {
        $officer = AuthService::current();
        if (! $officer) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi. Silakan login sebagai pengelola.'], 401);
        }
        if (! AuthService::canCurate($officer)) {
            return response()->json([
                'status' => 'forbidden',
                'code' => 'ROLE_FORBIDDEN',
                'message' => 'Hanya Walidata Diskominfo & Koordinator Bapperida yang dapat mengatur featured.',
            ], 403);
        }

        $body = $request->json()->all();
        $updates = [];
        if (isset($body['updates']) && is_array($body['updates'])) {
            $updates = $body['updates'];
        } elseif (! empty($body['id']) || ! empty($body['slug'])) {
            $updates[] = ['id' => $body['id'] ?? null, 'slug' => $body['slug'] ?? null, 'is_featured' => (bool) ($body['is_featured'] ?? false)];
        } else {
            return response()->json(['status' => 'error', 'message' => 'Parameter id atau slug wajib diisi'], 400);
        }

        try {
            DB::transaction(function () use ($updates) {
                foreach ($updates as $update) {
                    $isFeatured = (bool) ($update['is_featured'] ?? false);
                    $query = DB::table('datasets');
                    if (! empty($update['id'])) {
                        $affected = (clone $query)->where('id', $update['id'])->update(['is_featured' => $isFeatured, 'updated_at' => now()]);
                        if ($affected > 0) {
                            continue;
                        }
                    }
                    if (! empty($update['slug'])) {
                        $query->where('slug', $update['slug'])->update(['is_featured' => $isFeatured, 'updated_at' => now()]);
                    }
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan status unggulan dataset',
                'details' => $e->getMessage(),
            ], 500);
        }

        DatasetService::flushCache();

        return response()->json([
            'status' => 'success',
            'message' => 'Status unggulan dataset berhasil disimpan ke database dan langsung aktif di Beranda.',
            'data' => ['database' => true, 'file' => false],
            'updated_at' => now()->toIso8601String(),
        ]);
    }
}
