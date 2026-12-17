<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Services\AuthService;
use App\Services\DatasetService;
use App\Services\ExportService;
use App\Support\IngestionValidator;
use App\Support\TablePresentation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminDatasetApiController extends Controller
{
    public function store(Request $request)
    {
        $officer = AuthService::current();
        if (! $officer) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }
        if (! AuthService::canCurate($officer)) {
            return response()->json([
                'status' => 'forbidden',
                'code' => 'ROLE_FORBIDDEN',
                'message' => 'Hanya Walidata Diskominfo & Koordinator Bapperida yang dapat membuat tabel/dataset baru.',
            ], 403);
        }

        $body = $request->json()->all();
        $title = is_string($body['title'] ?? null) ? trim($body['title']) : '';
        $unit = is_string($body['unit'] ?? null) ? trim($body['unit']) : '';
        $organizationId = is_string($body['organization_id'] ?? null) ? trim($body['organization_id']) : '';
        $topicId = is_string($body['topic_id'] ?? null) ? trim($body['topic_id']) : '';
        $description = is_string($body['description'] ?? null) ? trim($body['description']) : '';

        if ($title === '' || $unit === '' || $organizationId === '' || $topicId === '') {
            return response()->json(['status' => 'error', 'message' => 'Judul, satuan, OPD produsen, dan topik urusan wajib diisi.'], 400);
        }

        $rawSlug = is_string($body['slug'] ?? null) && trim($body['slug']) !== ''
            ? trim($body['slug'])
            : Str::slug($title);
        $slug = trim(strtolower((string) preg_replace('/[^a-z0-9-]+/', '-', $rawSlug)), '-');
        if ($slug === '') {
            return response()->json(['status' => 'error', 'message' => 'Slug URL tidak valid.'], 400);
        }
        if (DB::table('datasets')->where('slug', $slug)->exists()) {
            return response()->json(['status' => 'error', 'code' => 'SLUG_EXISTS', 'message' => "Slug '{$slug}' sudah digunakan oleh tabel lain."], 409);
        }

        $frequency = in_array($body['frequency'] ?? null, ['tahunan', 'semesteran', 'kuartalan', 'bulanan'], true)
            ? $body['frequency'] : 'tahunan';
        $polarity = in_array($body['polarity'] ?? null, ['positive', 'negative', 'neutral'], true)
            ? $body['polarity'] : 'positive';
        $aggMethod = in_array($body['aggregation_method'] ?? null, ['sum', 'mean', 'weighted_mean', 'province_only', 'none'], true)
            ? $body['aggregation_method'] : 'none';

        $categoriesInput = is_array($body['categories'] ?? null) ? $body['categories'] : [];
        $cleanCats = [];
        foreach ($categoriesInput as $idx => $cat) {
            $code = strtoupper(trim((string) ($cat['code'] ?? '')));
            $name = trim((string) ($cat['name'] ?? ''));
            if ($code !== '' && $name !== '') {
                $cleanCats[$code] = ['code' => $code, 'name' => $name, 'order_index' => $idx + 1];
            }
        }
        $hasCategories = count($cleanCats) > 0;

        $presentation = TablePresentation::sanitize(is_array($body['presentation_config'] ?? null) ? $body['presentation_config'] : []);
        $id = (string) Str::uuid();
        $now = now();

        try {
            DB::transaction(function () use ($id, $organizationId, $topicId, $title, $slug, $description, $unit, $frequency, $polarity, $aggMethod, $hasCategories, $presentation, $cleanCats, $body, $now) {
                DB::table('datasets')->insert([
                    'id' => $id,
                    'organization_id' => $organizationId,
                    'topic_id' => $topicId,
                    'title' => $title,
                    'slug' => $slug,
                    'description' => $description !== '' ? $description : $title,
                    'unit' => $unit,
                    'data_type' => 'Numerik Kontinu',
                    'frequency' => $frequency,
                    'polarity' => $polarity,
                    'aggregation_method' => $aggMethod,
                    'has_categories' => $hasCategories,
                    'is_featured' => false,
                    'nature' => 'STATISTICAL_TIMESERIES',
                    'lifecycle_status' => 'published',
                    'keterbukaan' => 'terbuka',
                    'lisensi' => 'CC-BY-4.0',
                    'presentation_config' => json_encode($presentation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($cleanCats as $cat) {
                    DB::table('categories')->insert([
                        'id' => (string) Str::uuid(),
                        'dataset_id' => $id,
                        'code' => $cat['code'],
                        'name' => $cat['name'],
                        'order_index' => $cat['order_index'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $sdi = is_array($body['metadata_sdi'] ?? null) ? $body['metadata_sdi'] : [];
                DB::table('dataset_metadata_sdi')->insert([
                    'id' => (string) Str::uuid(),
                    'dataset_id' => $id,
                    'concept' => trim((string) ($sdi['concept'] ?? '')) ?: $title,
                    'definition' => trim((string) ($sdi['definition'] ?? '')) ?: ($description ?: $title),
                    'interpretation' => trim((string) ($sdi['interpretation'] ?? '')) ?: 'Semakin '.($polarity === 'negative' ? 'rendah' : 'tinggi').' nilai indikator menunjukkan capaian yang semakin baik.',
                    'calculation_method' => trim((string) ($sdi['calculation_method'] ?? '')) ?: 'Kompilasi data administratif OPD',
                    'measure' => $unit,
                    'update_frequency' => ucfirst($frequency),
                    'access_level' => 'Publik',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 'error', 'message' => 'Gagal membuat tabel/dataset baru: '.$e->getMessage()], 500);
        }

        DatasetService::flushCache();
        AnalyticsService::flushCache();

        return response()->json([
            'status' => 'success',
            'message' => "Tabel statistik '{$title}' berhasil dibuat. Anda dapat langsung mengisi data di tab Ingestion.",
            'data' => [
                'id' => $id,
                'slug' => $slug,
                'title' => $title,
                'presentation_config' => $presentation,
            ],
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $officer = AuthService::current();
        if (! $officer) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }
        if (! AuthService::canCurate($officer)) {
            return response()->json([
                'status' => 'forbidden',
                'code' => 'ROLE_FORBIDDEN',
                'message' => 'Hanya Walidata Diskominfo & Koordinator Bapperida yang dapat mengubah desain tabel dan metadata.',
            ], 403);
        }

        $existing = DB::table('datasets')->where('id', $id)->first();
        if (! $existing) {
            return response()->json(['status' => 'error', 'message' => 'Dataset tidak ditemukan.'], 404);
        }

        $body = $request->json()->all();
        $updates = ['updated_at' => now()];

        if (is_string($body['title'] ?? null) && trim($body['title']) !== '') {
            $updates['title'] = trim($body['title']);
        }
        if (is_string($body['description'] ?? null)) {
            $updates['description'] = trim($body['description']);
        }
        if (is_string($body['unit'] ?? null) && trim($body['unit']) !== '') {
            $updates['unit'] = trim($body['unit']);
        }
        if (is_string($body['organization_id'] ?? null) && trim($body['organization_id']) !== '') {
            $updates['organization_id'] = trim($body['organization_id']);
        }
        if (is_string($body['topic_id'] ?? null) && trim($body['topic_id']) !== '') {
            $updates['topic_id'] = trim($body['topic_id']);
        }
        if (in_array($body['frequency'] ?? null, ['tahunan', 'semesteran', 'kuartalan', 'bulanan'], true)) {
            $updates['frequency'] = $body['frequency'];
        }
        if (in_array($body['polarity'] ?? null, ['positive', 'negative', 'neutral'], true)) {
            $updates['polarity'] = $body['polarity'];
        }
        if (in_array($body['lifecycle_status'] ?? null, ['published', 'draft', 'archived'], true)) {
            $updates['lifecycle_status'] = $body['lifecycle_status'];
        }
        if (is_array($body['presentation_config'] ?? null)) {
            $sanitized = TablePresentation::sanitize($body['presentation_config']);
            $updates['presentation_config'] = json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        try {
            DB::transaction(function () use ($id, $updates, $body, $existing) {
                DB::table('datasets')->where('id', $id)->update($updates);

                if (is_array($body['metadata_sdi'] ?? null)) {
                    $sdi = $body['metadata_sdi'];
                    $sdiPayload = [
                        'concept' => trim((string) ($sdi['concept'] ?? '')) ?: ($updates['title'] ?? $existing->title),
                        'definition' => trim((string) ($sdi['definition'] ?? '')) ?: ($updates['description'] ?? $existing->description ?? ''),
                        'interpretation' => trim((string) ($sdi['interpretation'] ?? '')) ?: '-',
                        'calculation_method' => trim((string) ($sdi['calculation_method'] ?? '')) ?: '-',
                        'measure' => $updates['unit'] ?? $existing->unit,
                        'update_frequency' => ucfirst((string) ($updates['frequency'] ?? $existing->frequency)),
                        'updated_at' => now(),
                    ];
                    $existsSdi = DB::table('dataset_metadata_sdi')->where('dataset_id', $id)->exists();
                    if ($existsSdi) {
                        DB::table('dataset_metadata_sdi')->where('dataset_id', $id)->update($sdiPayload);
                    } else {
                        DB::table('dataset_metadata_sdi')->insert(array_merge($sdiPayload, [
                            'id' => (string) Str::uuid(),
                            'dataset_id' => $id,
                            'access_level' => 'Publik',
                            'created_at' => now(),
                        ]));
                    }
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan perubahan: '.$e->getMessage()], 500);
        }

        DatasetService::flushCache();
        AnalyticsService::flushCache();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan tabel & metadata SDI berhasil disimpan dan langsung aktif di portal publik.',
            'data' => [
                'id' => $id,
                'presentation_config' => isset($updates['presentation_config']) ? json_decode($updates['presentation_config'], true) : null,
            ],
        ]);
    }

    public function records(Request $request, string $id)
    {
        $year = $request->query('year') !== null ? (int) $request->query('year') : null;
        $categoryCode = is_string($request->query('category_code')) ? strtoupper(trim((string) $request->query('category_code'))) : null;

        $q = DB::table('data_records')
            ->leftJoin('categories', 'categories.id', '=', 'data_records.category_id')
            ->where('data_records.dataset_id', $id)
            ->select('data_records.region_code', 'data_records.year', 'data_records.value', 'data_records.status', 'categories.code as category_code');

        if ($year) {
            $q->where('data_records.year', $year);
        }
        if ($categoryCode !== null && $categoryCode !== '') {
            $q->whereRaw('UPPER(categories.code) = ?', [$categoryCode]);
        }

        $rows = $q->orderBy('data_records.region_code')->get()->map(fn ($r) => (array) $r)->all();

        return response()->json(['status' => 'success', 'data' => $rows]);
    }

    public function templateXlsx(Request $request, string $id)
    {
        $slug = DatasetService::getDatasetSlugById($id) ?? $id;
        $dataset = DatasetService::getDatasetBySlug($slug);
        if (! $dataset) {
            return response()->json(['status' => 'error', 'message' => 'Dataset tidak ditemukan.'], 404);
        }
        $year = (int) ($request->query('year') ?: now()->year);
        $regions = DatasetService::getRegions();
        $buffer = ExportService::generateTemplateXLSXBuffer($dataset, $regions, $year);

        return response($buffer, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_input_'.$dataset['slug'].'_'.$year.'.xlsx"',
        ]);
    }

    public function parseFile(Request $request)
    {
        $file = $request->file('file');
        $datasetId = trim((string) $request->input('dataset_id', ''));
        if (! $file || ! $file->isValid()) {
            return response()->json(['status' => 'error', 'message' => 'Berkas unggahan tidak valid.'], 400);
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return response()->json(['status' => 'error', 'message' => 'Ukuran berkas melebihi batas 5 MB.'], 413);
        }
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Format berkas harus .xlsx, .xls, atau .csv.'], 415);
        }

        $parsed = ExportService::parseUploadedSpreadsheet($file->getRealPath(), $ext);
        if (! $parsed['ok']) {
            return response()->json(['status' => 'error', 'message' => $parsed['message']], 422);
        }

        $regions = DatasetService::getRegions();
        $regionMap = [];
        foreach ($regions as $r) {
            $regionMap[(string) $r['code']] = (string) $r['name'];
        }
        $cats = DB::table('categories')->where('dataset_id', $datasetId)->pluck('code')->map(fn ($c) => strtoupper(trim((string) $c)))->all();
        $catRequired = count($cats) > 0;
        $seenKeys = [];

        $preview = [];
        foreach ($parsed['records'] as $raw) {
            $rowCheck = IngestionValidator::parseRow($raw, (int) $raw['line']);
            $err = $rowCheck['error'];
            $rec = $rowCheck['record'];

            $rc = (string) ($rec['region_code'] ?? $raw['region_code']);
            $cat = $rec['category_code'] ?? strtoupper(trim((string) ($raw['category_code'] ?? '')));

            if (! $err && ! isset($regionMap[$rc])) {
                $err = "Baris {$raw['line']}: kode wilayah '{$rc}' tidak terdaftar di master BPS.";
            }
            if (! $err && $catRequired && ! $cat) {
                $err = "Baris {$raw['line']}: kode kategori wajib diisi (".implode(', ', $cats).').';
            }
            if (! $err && $cat && $catRequired && ! in_array($cat, $cats, true)) {
                $err = "Baris {$raw['line']}: kode kategori '{$cat}' tidak terdaftar pada dataset ini.";
            }
            if (! $err && $cat && ! $catRequired) {
                $err = "Baris {$raw['line']}: dataset ini tidak memiliki kategori; kosongkan category_code.";
            }
            if (! $err && $rec) {
                $dupKey = $rc.'|'.$rec['year'].'|'.($cat ?? '');
                if (isset($seenKeys[$dupKey])) {
                    $err = "Baris {$raw['line']}: duplikat kunci (wilayah {$rc}, tahun {$rec['year']}) dengan baris {$seenKeys[$dupKey]}.";
                } else {
                    $seenKeys[$dupKey] = $raw['line'];
                }
            }

            $preview[] = [
                'line' => (int) $raw['line'],
                'region_code' => $rc,
                'region_name' => $raw['region_name'] ?: ($regionMap[$rc] ?? 'Wilayah'),
                'year' => $rec ? $rec['year'] : (int) $raw['year'],
                'category' => $cat ?: '',
                'value' => $rec ? $rec['value'] : 0,
                'status' => $rec ? $rec['status'] : ($raw['status'] ?: 'provisional'),
                'isValid' => $err === null,
                'errors' => $err ? [$err] : [],
            ];
        }

        return response()->json([
            'status' => 'success',
            'filename' => $file->getClientOriginalName(),
            'rows' => $preview,
        ]);
    }
}
