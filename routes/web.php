<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MonitorController;

// Web dashboards (Should ideally be protected by standard session Auth middleware)
Route::prefix('monitor')->group(function () {
    Route::get('/dashboard', [MonitorController::class, 'dashboard']);
    Route::get('/clients', [MonitorController::class, 'clients']);
    Route::get('/logs', [MonitorController::class, 'fetchLogs']);
});
