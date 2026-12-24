<?php

use App\Http\Controllers\Api\DailyReportController;
use App\Http\Controllers\Api\MechanicalInspectionController;
use App\Http\Controllers\Api\P2hController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/**
 * Autentikasi - terbitkan token API dari username & password.
 * POST /api/login
 */
Route::post('login', [TokenController::class, 'login'])->name('api.login');

/**
 * REST API - Daily Report
 * Proteksi: token Sanctum + role/permission modul daily_report.
 * Endpoint: /api/daily-reports
 */
Route::get('daily-report-options', [DailyReportController::class, 'options'])
    ->middleware('auth:sanctum')
    ->name('api.daily_report.options');

Route::resource('daily-reports', DailyReportController::class)
    ->parameters(['daily-reports' => 'daily_report'])
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->middleware('auth:sanctum')
    ->names('api.daily_report');

/**
 * REST API - P2H (Pre-use Inspection / Pengecekan Harian)
 * Proteksi: token Sanctum.
 * Endpoint: /api/p2hs
 */
Route::get('p2h-options', [P2hController::class, 'options'])
    ->middleware('auth:sanctum')
    ->name('api.p2h.options');

Route::resource('p2hs', P2hController::class)
    ->parameters(['p2hs' => 'p2h'])
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->middleware('auth:sanctum')
    ->names('api.p2h');

/**
 * REST API - Mechanical Inspection
 * Proteksi: token Sanctum.
 * Endpoint: /api/mechanical-inspections
 */
Route::get('mechanical-inspection-options', [MechanicalInspectionController::class, 'options'])
    ->middleware('auth:sanctum')
    ->name('api.mechanical_inspection.options');

Route::resource('mechanical-inspections', MechanicalInspectionController::class)
    ->parameters(['mechanical-inspections' => 'mechanical_inspection'])
    ->only(['index', 'store', 'show', 'update', 'destroy'])
    ->middleware('auth:sanctum')
    ->names('api.mechanical_inspection');
