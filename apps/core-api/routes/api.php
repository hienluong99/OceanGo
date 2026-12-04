<?php

use App\Domains\Crewing\Http\Controllers\SeafarerCertificateController;
use App\Domains\Crewing\Http\Controllers\SeafarerController;
use App\Domains\Fleet\Http\Controllers\ComplianceController;
use App\Domains\Fleet\Http\Controllers\VesselController;
use App\Domains\MasterData\Http\Controllers\MasterDataController;
use App\Domains\Payroll\Http\Controllers\PayrollController;
use App\Domains\Payroll\Http\Controllers\RestHoursController;
use App\Domains\Rotation\Http\Controllers\ContractController;
use App\Domains\Rotation\Http\Controllers\RotationController;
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

        Route::prefix('crewing')->group(function () {
            Route::get('/seafarers', [SeafarerController::class, 'index']);
            Route::post('/seafarers', [SeafarerController::class, 'store']);
            Route::get('/seafarers/{seafarer}', [SeafarerController::class, 'show']);
            Route::put('/seafarers/{seafarer}', [SeafarerController::class, 'update']);
            Route::post('/seafarers/{seafarer}/transition', [SeafarerController::class, 'transition']);
            Route::post('/seafarers/{seafarer}/sea-services', [SeafarerController::class, 'storeSeaService']);

            Route::post('/seafarers/{seafarer}/certificates/presign-upload', [SeafarerCertificateController::class, 'presignUpload']);
            Route::post('/seafarers/{seafarer}/certificates', [SeafarerCertificateController::class, 'store']);

            Route::get('/certificates/expiring', [SeafarerCertificateController::class, 'expiring']);
            Route::post('/certificates/{certificate}/renew', [SeafarerCertificateController::class, 'renew']);
            Route::get('/certificates/{certificate}/download-url', [SeafarerCertificateController::class, 'downloadUrl']);
        });

        Route::prefix('fleet')->group(function () {
            Route::get('/readiness', [VesselController::class, 'readiness']);
            Route::get('/vessels', [VesselController::class, 'index']);
            Route::post('/vessels', [VesselController::class, 'store']);
            Route::get('/vessels/{vessel}', [VesselController::class, 'show']);
            Route::put('/vessels/{vessel}', [VesselController::class, 'update']);
            Route::post('/vessels/{vessel}/safe-manning', [VesselController::class, 'upsertSafeManning']);
            Route::post('/vessels/{vessel}/statutory-certificates', [VesselController::class, 'storeStatutoryCertificate']);
            Route::post('/vessels/{vessel}/assign-crew', [VesselController::class, 'assignCrew']);

            Route::get('/compliance-rules', [ComplianceController::class, 'rules']);
            Route::post('/compliance-rules', [ComplianceController::class, 'storeRule']);
            Route::post('/compliance-check', [ComplianceController::class, 'check']);
        });

        Route::prefix('rotation')->group(function () {
            Route::get('/contracts', [ContractController::class, 'index']);
            Route::post('/contracts', [ContractController::class, 'store']);
            Route::post('/contracts/{contract}/sign', [ContractController::class, 'sign']);

            Route::get('/rotations', [RotationController::class, 'index']);
            Route::post('/rotations', [RotationController::class, 'store']);
            Route::post('/rotations/{rotation}/approve', [RotationController::class, 'approve']);
            Route::post('/rotations/{rotation}/execute', [RotationController::class, 'execute']);
            Route::patch('/checklists/{checklist}', [RotationController::class, 'toggleChecklist']);

            Route::get('/vessels/{vessel}/imo-crew-list', [RotationController::class, 'imoCrewList']);
            Route::get('/vessels/{vessel}/imo-crew-list/csv', [RotationController::class, 'imoCrewListCsv']);
        });

        Route::prefix('payroll')->group(function () {
            Route::get('/wage-scales', [PayrollController::class, 'wageScales']);
            Route::get('/runs', [PayrollController::class, 'runs']);
            Route::post('/runs/generate', [PayrollController::class, 'generate']);
            Route::post('/runs/{payrollRun}/approve', [PayrollController::class, 'approve']);
            Route::post('/allotments', [PayrollController::class, 'storeAllotment']);
            Route::post('/cash-advances', [PayrollController::class, 'storeCashAdvance']);

            Route::get('/rest-hours', [RestHoursController::class, 'index']);
            Route::post('/rest-hours', [RestHoursController::class, 'store']);
            Route::post('/rest-hours/{record}/lock', [RestHoursController::class, 'lock']);
        });
    });
});
