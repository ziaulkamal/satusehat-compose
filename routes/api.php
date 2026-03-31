<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SatuSehatController;
use App\Http\Controllers\Api\ClientController;

// SatuSehat Endpoints (Protected by HMAC Signature & Logged)
Route::middleware(['client.signature', 'api.log'])->group(function () {
    Route::post('/get-token', [SatuSehatController::class, 'getToken']);
    Route::post('/identity/nik', [SatuSehatController::class, 'getIdentityByNik']);
    Route::post('/identity/search', [SatuSehatController::class, 'getIdentityBySearch']);
});

// Client Management (Should ideally be protected by Auth/Sanctum in production)
Route::prefix('clients')->group(function () {
    Route::get('/list', [ClientController::class, 'index']);
    Route::post('/create', [ClientController::class, 'store']);
    Route::patch('/toggle/{id}', [ClientController::class, 'toggleStatus']);
    Route::delete('/delete/{id}', [ClientController::class, 'destroy']);
});
