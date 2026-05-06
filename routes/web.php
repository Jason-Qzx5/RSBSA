<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;

Route::get('/', [UserController::class, 'home'])->name('home');
Route::get('/files', [UserController::class, 'listFiles'])->name('user.files');
Route::get('/files/{id}/download', [UserController::class, 'downloadFile'])->name('user.files.download');

Route::prefix('rsbsa')->name('rsbsa.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/commodity-statistics', [DashboardController::class, 'commodityStatistics'])->name('commodity-statistics');
    Route::get('/commodity-statistics/data', [DashboardController::class, 'commodityStatisticsData'])->name('commodity-statistics.data');
    Route::get('/commodity-statistics/export/csv', [DashboardController::class, 'commodityStatisticsExportCsv'])->name('commodity-statistics.export.csv');
    Route::get('/livestock-statistics', [DashboardController::class, 'livestockStatistics'])->name('livestock-statistics');
    Route::get('/livestock-statistics/data', [DashboardController::class, 'livestockStatisticsData'])->name('livestock-statistics.data');
    Route::get('/livestock-statistics/export/csv', [DashboardController::class, 'livestockStatisticsExportCsv'])->name('livestock-statistics.export.csv');
    Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');
    Route::get('/records', [DashboardController::class, 'records'])->name('records');
    Route::get('/locations', [DashboardController::class, 'locations'])->name('locations');
    Route::get('/export/csv', [DashboardController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export/excel', [DashboardController::class, 'exportExcel'])->name('export.excel');
    Route::get('/upload', [DashboardController::class, 'uploadForm'])->name('upload');
    Route::post('/upload', [DashboardController::class, 'uploadStore'])->name('upload.store');
    Route::get('/upload/{id}/download', [DashboardController::class, 'uploadDownload'])->name('upload.download');
    Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');
    Route::get('/duplicates', [DashboardController::class, 'duplicates'])->name('duplicates');
    Route::post('/duplicates/resolve', [DashboardController::class, 'resolveAllDuplicates'])->name('duplicates.resolve');
    Route::post('/duplicates/resolve-group', [DashboardController::class, 'resolveDuplicateGroup'])->name('duplicates.resolve-group');
    Route::delete('/duplicates/{id}', [DashboardController::class, 'deleteDuplicate'])->name('duplicates.delete');
});

Route::get('/admin/dashboard', function () {
    return view('dashboard');
})->name('admin.dashboard');

Route::get('/admin/upload', [DashboardController::class, 'adminUploadForm'])->name('upload.form');
Route::post('/admin/upload', [DashboardController::class, 'adminUploadStore'])->name('upload.store');

Route::get('/admin/files', [FileController::class, 'listFiles'])->name('files.index');
Route::delete('/admin/files/{id}', [FileController::class, 'deleteFile'])->name('files.delete');
Route::get('/admin/files/{id}/download', [FileController::class, 'downloadFile'])->name('files.download');
