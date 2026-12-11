<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\NclcBandController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/nclc-bands', NclcBandController::class);
});
