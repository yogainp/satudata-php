<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AdminDatasetApiController;
use App\Http\Controllers\Api\CatalogApiController;
use App\Http\Controllers\Api\CkanController;
use App\Http\Controllers\Api\DataRequestApiController;
use App\Http\Controllers\Api\DatasetApiController;
use App\Http\Controllers\Api\ReleaseCalendarApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Publik — dataset
    Route::get('/datasets', [DatasetApiController::class, 'index']);
    Route::get('/datasets/featured', [DatasetApiController::class, 'featuredIndex']);
    Route::get('/datasets/{slug}/export', [DatasetApiController::class, 'export']);
    Route::get('/datasets/{slug}', [DatasetApiController::class, 'show']);

    // Publik — katalog & pencarian
    Route::get('/search', [CatalogApiController::class, 'search']);
    Route::get('/topics', [CatalogApiController::class, 'topics']);
    Route::get('/organizations', [CatalogApiController::class, 'organizations']);
    Route::get('/regions', [CatalogApiController::class, 'regions']);
    Route::get('/regions/geojson', [CatalogApiController::class, 'geojson']);

    // Publik — jadwal rilis
    Route::get('/release-calendar', [ReleaseCalendarApiController::class, 'index']);
    Route::get('/release-calendar/export', [ReleaseCalendarApiController::class, 'export']);
    Route::get('/release-calendar/{id}', [ReleaseCalendarApiController::class, 'show']);

    // Publik — proxy dokumen (stateless)
    Route::get('/pdf-proxy', [AdminApiController::class, 'pdfProxy']);

    // Rute stateful (membutuhkan sesi / CSRF)
    Route::middleware('api.stateful')->group(function () {
        // Publik — narasi & permintaan data
        Route::post('/narrative/generate', [AdminApiController::class, 'narrativeGenerate']);
        Route::post('/data-requests', [DataRequestApiController::class, 'store'])->middleware('throttle:20,1');

        // Auth pengelola
        Route::post('/auth/login', [AdminApiController::class, 'login']);
        Route::post('/auth/logout', [AdminApiController::class, 'logout']);
        Route::get('/auth/me', [AdminApiController::class, 'me']);

        // Admin (wajib sesi)
        Route::middleware('admin.auth')->group(function () {
            Route::post('/datasets/featured', [DatasetApiController::class, 'featuredStore']);
            Route::post('/topics', [CatalogApiController::class, 'topics']);
            Route::get('/import-logs', [AdminApiController::class, 'importLogs']);
            Route::post('/ingestion', [AdminApiController::class, 'ingestion']);
            Route::get('/narrative/versions', [AdminApiController::class, 'narrativeVersionsIndex']);
            Route::post('/narrative/versions', [AdminApiController::class, 'narrativeVersionsStore']);
            Route::post('/narrative/versions/{id}', [AdminApiController::class, 'narrativeVersionsTransition']);

            // CRUD Tabel Statistik / Dataset, Desain Tampilan, Template Excel & Parser Unggahan
            Route::post('/admin/datasets', [AdminDatasetApiController::class, 'store']);
            Route::put('/admin/datasets/{id}', [AdminDatasetApiController::class, 'update']);
            Route::get('/admin/datasets/{id}/records', [AdminDatasetApiController::class, 'records']);
            Route::get('/admin/datasets/{id}/template', [AdminDatasetApiController::class, 'templateXlsx']);
            Route::post('/admin/ingestion/parse-file', [AdminDatasetApiController::class, 'parseFile']);
            Route::get('/admin/data-requests', [DataRequestApiController::class, 'index']);
            Route::patch('/admin/data-requests/{id}', [DataRequestApiController::class, 'update']);
        });
    });
});

// Penerima laporan CSP report-only (Phase 45)
Route::post('/csp-report', [AdminApiController::class, 'cspReport']);

// Facade CKAN v3
Route::prefix('3/action')->group(function () {
    Route::get('/package_search', [CkanController::class, 'packageSearch']);
    Route::match(['get', 'post'], '/package_show', [CkanController::class, 'packageShow']);
    Route::options('/package_search', fn () => response('', 200, [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
    ]));
    Route::options('/package_show', fn () => response('', 200, [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
    ]));
});
