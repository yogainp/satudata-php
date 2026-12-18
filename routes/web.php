<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RegionProfileController;
use App\Http\Controllers\ReleaseCalendarController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::middleware('cache.headers:private;etag')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/dataset', [CatalogController::class, 'index'])->name('dataset.index');
    Route::get('/dataset/{slug}', [DatasetController::class, 'show'])->name('dataset.show');
    Route::get('/wilayah', [RegionProfileController::class, 'index'])->name('wilayah.index');
    Route::get('/wilayah/{code}', [RegionProfileController::class, 'show'])->name('wilayah.show');
    Route::get('/analisis', [AnalyticsController::class, 'index'])->name('analisis.index');
    Route::get('/analisis/eksplorasi', [AnalyticsController::class, 'explore'])->name('analisis.explore');
    Route::get('/analisis/{story}', [AnalyticsController::class, 'show'])->name('analisis.show');
    Route::get('/jadwal-rilis', [ReleaseCalendarController::class, 'index'])->name('jadwal-rilis');
    Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('api-docs');
});

Route::get('/wilayah/{code}/export', [RegionProfileController::class, 'export'])->name('wilayah.export');
Route::redirect('/data-ingestion', '/admin?tab=ingestion');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware('admin.auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
});
