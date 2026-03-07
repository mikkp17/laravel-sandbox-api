<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreKpiController;
use App\Http\Controllers\StoreTimeseriesController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [MeController::class, 'show']);
    Route::get('/stores', [StoreController::class, 'index']);
    Route::get('/stores/{store}/kpis', [StoreKpiController::class, 'show'])->whereNumber('store');
    Route::get('/stores/{store}/timeseries', [StoreTimeseriesController::class, 'show'])->whereNumber('store');
});
