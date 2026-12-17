<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\DatasetService;
use App\Services\NarrativeService;
use App\Support\IngestionValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AdminApiController extends Controller
{
    public function importLogs()
    {
        $rows = DB::table('import_logs')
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

        return response()->json(['status' => 'success', 'data' => $rows]);
    }

    public function ingestion(Request $request)
    {
        $officer = AuthService::current();
        if (! $officer) {
            return response()->json(['status' => 'error', 'code' => 'unauthenticated', 'message' => 'Tidak terautentikasi. Silakan login sebagai pengelola data.'], 401);
        }

        $rawBody = $request->getContent();
        if (strlen($rawBody) > IngestionValidator::MAX_BODY_BYTES) {
            return response()->json([
                'status' => 'error',
                'code' => 'payload_too_large',
                'message' => 'Body request melebihi batas '.IngestionValidator::MAX_BODY_BYTES.' byte.',
            ], 413);
        }

        $parsedBody = json_decode($rawBody, true);
        if (! is_array($parsedBody)) {
            return response()->json(['status' => 'error', 'code' => 'invalid_json', 'message' => 'Body request bukan JSON yang valid.'], 400);
        }

        $validation = IngestionValidator::validatePayload($parsedBody);
        if (! $validation['ok']) {
            $status = $validation['code'] === 'too_many_rows' ? 413 : ($validation['code'] === 'no_records' ? 422 : 400);

            return response()->json(['status' => 'error', 'code' => $validation['code'], 'message' => $validation['message']], $status);
        }

        ['datasetId' => $datasetId, 'filename' => $filename, 'rows' => $rows] = $validation['payload'];

        $isUuid = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $datasetId) === 1;
        $datasetRow = DB::table('datasets')
            ->leftJoin('organizations', 'organizations.id', '=', 'datasets.organization_id')
            ->where($isUuid ? 'datasets.id' : 'datasets.slug', $datasetId)
            ->select('datasets.id', 'datasets.slug', 'datasets.title', 'organizations.slug as organization_slug')
            ->first();

        if (! $datasetRow) {
            return response()->json(['status' => 'error', 'code' => 'dataset_not_found', 'message' => "Dataset '{$datasetId}' tidak ditemukan."], 404);
        }

        if (! AuthService::canIngest($officer, (string) ($datasetRow->organization_slug ?? ''))) {
            $roleTitle = $officer['role_title'] ?? $officer['role'];

            return response()->json([
                'status' => 'forbidden',
                'code' => 'rbac_denied',
                'message' => "Akses Ditolak (RBAC): Anda login sebagai {$roleTitle} ({$officer['organization_slug']}), tidak berwenang memperbarui dataset '{$datasetRow->title}'.",
            ], 403);
        }

        $categories = DB::table('categories')->where('dataset_id', $datasetRow->id)->get();
        $categoryMap = [];
        foreach ($categories as $cat) {
            if ($cat->code && $cat->id) {
                $categoryMap[strtoupper(trim((string) $cat->code))] = $cat->id;
            }
        }

        $validRegionCodes = [];
        foreach (DB::table('regions')->whereIn('type', ['provinsi', 'kabupaten', 'kota'])->get() as $region) {
            if ($region->is_active !== false) {
                $validRegionCodes[(string) $region->code] = true;
            }
        }

        $errors = [];
        $invalidRows = [];
        $validatedRecords = [];
        foreach ($rows as $parsed) {
            if (! $parsed['record']) {
                $invalidRows[] = ['row' => $parsed['rowNumber'], 'error' => $parsed['error'] ?? 'Baris tidak valid.'];
                continue;
            }
            $rec = $parsed['record'];
            $regionCode = $rec['region_code'];
            if (! isset($validRegionCodes[$regionCode])) {
                $invalidRows[] = ['row' => $parsed['rowNumber'], 'error' => "Baris {$parsed['rowNumber']}: kode wilayah '{$regionCode}' tidak terdaftar di master BPS."];
                continue;
            }
            $categoryId = null;
            if ($rec['category_code']) {
                if (count($categories) === 0) {
                    $invalidRows[] = ['row' => $parsed['rowNumber'], 'error' => "Baris {$parsed['rowNumber']}: dataset ini tidak memiliki kategori; category_code harus kosong."];
                    continue;
                }
                $categoryId = $categoryMap[$rec['category_code']] ?? null;
                if (! $categoryId) {
                    $invalidRows[] = ['row' => $parsed['rowNumber'], 'error' => "Baris {$parsed['rowNumber']}: kode kategori '{$rec['category_code']}' tidak terdaftar pada dataset ini."];
                    continue;
                }
            } elseif (count($categories) > 0) {
                $invalidRows[] = ['row' => $parsed['rowNumber'], 'error' => "Baris {$parsed['rowNumber']}: kode kategori wajib diisi untuk dataset ini."];
                continue;
            }

            $validatedRecords[] = [
                'region_code' => $regionCode,
                'category_id' => $categoryId,
                'year' => $rec['year'],
                'period_type' => 'tahunan',
                'period_label' => (string) $rec['year'],
                'period_value' => null,
                'value' => $rec['value'],
                'status' => $rec['status'],
                'source' => 'excel',
            ];
        }

        foreach (array_slice($invalidRows, 0, 5) as $inv) {
            $errors[] = $inv['error'];
        }

        if (count($validatedRecords) === 0) {
            return response()->json([
                'status' => 'error',
                'code' => 'no_valid_rows',
                'message' => 'Tidak ada baris valid yang dapat disimpan ('.count($invalidRows).' baris ditolak).',
                'summary' => [
                    'total_rows' => count($rows),
                    'valid_rows' => 0,
                    'invalid_rows' => count($invalidRows),
                    'errors' => $errors,
                ],
            ], 422);
        }

        $roleLabel = $officer['role'] === 'walidata_diskominfo' ? 'Walidata Diskominfo' : ($officer['organization_slug'] ?: 'Admin OPD');
        $uploaderTag = $officer['name'].($officer['nip'] ? ' [NIP: '.$officer['nip'].']' : '').' ('.$roleLabel.')';

        try {
            $resultRaw = DB::selectOne(
                'select public.ingest_data_records(?, ?, ?, ?, ?::jsonb) as result',
                [
                    $datasetRow->id,
                    $officer['id'],
                    $filename,
                    $uploaderTag,
                    json_encode($validatedRecords),
                ]
            )->result ?? null;
            $result = is_string($resultRaw) ? json_decode($resultRaw, true) : (array) $resultRaw;
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            report($e);
            if (str_contains($message, 'DATASET_NOT_FOUND')) {
                return response()->json(['status' => 'error', 'code' => 'dataset_not_found', 'message' => 'Dataset target tidak ditemukan saat transaksi dijalankan.'], 404);
            }
            if (str_contains($message, 'REGION_NOT_FOUND')) {
                return response()->json(['status' => 'error', 'code' => 'region_not_found', 'message' => 'Kode wilayah tidak terdaftar di master BPS.'], 422);
            }
            if (str_contains($message, 'CATEGORY_NOT_FOUND')) {
                return response()->json(['status' => 'error', 'code' => 'category_not_found', 'message' => 'Kode kategori tidak terdaftar pada dataset ini.'], 422);
            }
            if (str_contains($message, 'INVALID_STATUS')) {
                return response()->json(['status' => 'error', 'code' => 'invalid_status', 'message' => 'Status data tidak valid (final|provisional|estimasi).'], 422);
            }
            if (str_contains($message, 'INVALID_SOURCE')) {
                return response()->json(['status' => 'error', 'code' => 'invalid_source', 'message' => 'Sumber data tidak valid.'], 422);
            }
            if (str_contains($message, 'cannot affect row a second time')) {
                return response()->json(['status' => 'error', 'code' => 'duplicate_rows', 'message' => 'Payload berisi baris duplikat untuk kunci yang sama (dataset, wilayah, kategori, tahun, periode).'], 422);
            }

            return response()->json(['status' => 'error', 'code' => 'persistence_failed', 'message' => 'Gagal menyimpan data ke database. Tidak ada perubahan yang dilaporkan sebagai sukses.'], 500);
        }

        if (! is_array($result) || empty($result['persisted'])) {
            return response()->json(['status' => 'error', 'code' => 'persistence_unconfirmed', 'message' => 'Database tidak mengonfirmasi penyimpanan. Tidak ada perubahan yang dilaporkan sebagai sukses.'], 500);
        }

        $insertedRows = (int) ($result['inserted_rows'] ?? 0);
        $updatedRows = (int) ($result['updated_rows'] ?? 0);
        $processedRows = $insertedRows + $updatedRows;

        DatasetService::flushCache();
        \App\Services\AnalyticsService::flushCache();
        \App\Services\ReleaseCalendarService::flushCache();

        return response()->json([
            'status' => 'success',
            'message' => "Ingestion selesai: {$insertedRows} baris baru, {$updatedRows} baris diperbarui oleh {$uploaderTag}.",
            'persisted' => true,
            'summary' => [
                'total_rows' => count($rows),
                'valid_rows' => count($validatedRecords),
                'invalid_rows' => count($invalidRows),
                'processed_rows' => $processedRows,
                'persisted_rows' => $processedRows,
                'inserted_rows' => $insertedRows,
                'updated_rows' => $updatedRows,
                'conflict_rows' => $updatedRows,
                'conflict_rows_known' => true,
                'persisted' => true,
                'audit_logged' => true,
                'uploader' => $uploaderTag,
                'timestamp' => now()->toIso8601String(),
                'errors' => $errors,
                'invalid_row_details' => array_slice($invalidRows, 0, 20),
            ],
        ]);
    }

    public function narrativeGenerate(Request $request)
    {
        $officer = AuthService::current();
        $allowLlm = $officer !== null;
        $body = $request->json()->all();
        $slug = is_string($body['slug'] ?? null) ? trim($body['slug']) : '';
        if ($slug === '') {
            return response()->json(['status' => 'error', 'message' => "Parameter 'slug' harus diisi"], 400);
        }
        $dataset = DatasetService::getDatasetBySlug($slug);
        if (! $dataset) {
            return response()->json(['status' => 'error', 'message' => 'Dataset tidak ditemukan'], 404);
        }
        $categoryCode = is_string($body['categoryCode'] ?? null) ? $body['categoryCode'] : null;
        $tone = in_array($body['tone'] ?? null, ['executive', 'public', 'journalist'], true) ? $body['tone'] : 'executive';
        $context = NarrativeService::buildAnalyticsContext($dataset, $categoryCode);
        $narrative = NarrativeService::generateNarrative($context, $tone, $allowLlm);

        return response()->json([
            'status' => 'success',
            'data' => array_merge($narrative, [
                'dataset_title' => $dataset['title'],
                'tone' => $tone,
            ]),
        ]);
    }

    public function pdfProxy(Request $request)
    {
        $targetUrl = $request->query('url');
        if (! $targetUrl || ! is_string($targetUrl)) {
            return response()->json(['error' => "Parameter 'url' wajib disertakan"], 400);
        }
        $parts = parse_url($targetUrl);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            return response()->json(['error' => 'URL tidak valid'], 400);
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $allowed = false;
        if ($scheme === 'https') {
            $allowed = str_ends_with($host, '.go.id') && ! str_starts_with($host, '.');
        } elseif ($scheme === 'http' && $host === 'localhost' && ! app()->isProduction()) {
            $allowed = true;
        }
        if (! $allowed) {
            return response()->json(['error' => 'Domain berkas tidak diizinkan untuk diproksi'], 403);
        }

        $allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel',
            'application/octet-stream',
        ];
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ])->withoutRedirecting()->timeout(10)->get($targetUrl);
            if (! $response->successful()) {
                return response()->json(['error' => 'Gagal mengunduh dokumen dari server asal (HTTP '.$response->status().')'], $response->status());
            }
            $contentType = strtolower(trim(explode(';', $response->header('Content-Type') ?: 'application/pdf')[0]));
            if (! in_array($contentType, $allowedTypes, true)) {
                return response()->json(['error' => "Tipe konten '{$contentType}' tidak diizinkan untuk diproksi"], 415);
            }
            $body = $response->body();
            if (strlen($body) > 20 * 1024 * 1024) {
                return response()->json(['error' => 'Dokumen terlalu besar'], 413);
            }

            return response($body, 200, [
                'Content-Type' => $contentType,
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'public, max-age=3600, s-maxage=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Terjadi kesalahan saat memproses dokumen: '.$e->getMessage()], 502);
        }
    }

    public function login(Request $request)
    {
        $body = $request->json()->all();
        $identifier = is_string($body['identifier'] ?? null) ? $body['identifier'] : '';
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';
        if (trim($identifier) === '') {
            return response()->json(['status' => 'error', 'message' => 'NIP atau Email ASN resmi wajib diisi.'], 400);
        }
        $officer = AuthService::login($identifier, $password);
        if (! $officer) {
            return response()->json(['status' => 'error', 'message' => 'Kredensial tidak ditemukan. Pastikan NIP/Email dan Kata Sandi sesuai.'], 401);
        }
        $callback = $body['callbackUrl'] ?? '/admin';
        if (! is_string($callback) || ! str_starts_with($callback, '/') || str_starts_with($callback, '//')) {
            $callback = '/admin';
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Selamat datang, '.$officer['name'].'. Sesi berhasil diautentikasi.',
            'redirectTo' => $callback,
            'officer' => $officer,
        ]);
    }

    public function logout()
    {
        AuthService::logout();

        return response()->json(['status' => 'success', 'message' => 'Sesi berakhir.']);
    }

    public function me()
    {
        $officer = AuthService::current();
        if (! $officer) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }

        return response()->json(['status' => 'success', 'officer' => $officer]);
    }
}
