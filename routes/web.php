<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReleaseCalendarController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dataset', [CatalogController::class, 'index'])->name('dataset.index');
Route::get('/dataset/{slug}', [DatasetController::class, 'show'])->name('dataset.show');
Route::get('/analisis', [AnalyticsController::class, 'index'])->name('analisis.index');
Route::get('/analisis/{story}', [AnalyticsController::class, 'show'])->name('analisis.show');
Route::get('/jadwal-rilis', [ReleaseCalendarController::class, 'index'])->name('jadwal-rilis');
Route::redirect('/data-ingestion', '/admin?tab=ingestion');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware('admin.auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
});
