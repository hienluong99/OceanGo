<?php

use App\Domains\MasterData\Http\Controllers\MasterDataController;
use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'service' => 'oceango-core-api',
        'status' => 'ok',
    ]));

    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::prefix('master-data')->group(function () {
            Route::get('/summary', [MasterDataController::class, 'summary']);
            Route::get('/countries', [MasterDataController::class, 'countries']);
            Route::get('/ports', [MasterDataController::class, 'ports']);
            Route::get('/ranks', [MasterDataController::class, 'ranks']);
            Route::get('/vessel-types', [MasterDataController::class, 'vesselTypes']);
            Route::get('/certificate-types', [MasterDataController::class, 'certificateTypes']);
            Route::get('/currencies', [MasterDataController::class, 'currencies']);
        });
    });
});
