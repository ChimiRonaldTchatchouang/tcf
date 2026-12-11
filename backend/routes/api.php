<?php

use App\Http\Controllers\Api\DiagnosticController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\NclcBandController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/nclc-bands', NclcBandController::class);

    // Diagnostic gratuit, sans compte.
    Route::prefix('diagnostic')->middleware('throttle:60,1')->group(function () {
        Route::post('/step', [DiagnosticController::class, 'step']);
        Route::get('/writing', [DiagnosticController::class, 'writing']);
        Route::post('/result', [DiagnosticController::class, 'result']);
    });
});
