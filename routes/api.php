<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelemetryController;

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::prefix('v1')->group(function () {

        Route::post(
            '/telemetry',
            [TelemetryController::class, 'store']
        );

        Route::get(
            '/telemetry/realtime',
            [TelemetryController::class, 'getLatest']
        );

        Route::get(
            '/telemetry/history',
            [TelemetryController::class, 'getHistorical']
        );

    });
});