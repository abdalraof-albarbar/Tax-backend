<?php

use App\Http\Controllers\InspectorVisitController;
use App\Http\Controllers\InspectorReportController;
use App\Http\Controllers\InspectorTaskController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginInspector'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/abdo', function () {
        return response()->json(['message' => 'Hello, abdo!'], 200);
    });
});

Route::middleware(['auth:sanctum', 'role:inspector'])->group(function () {
    Route::get('/me', [UserController::class, 'me']);

    // the inspector's own visits only
    Route::get('/visits', [InspectorVisitController::class, 'index']);
    Route::get('/visits/{visit}', [InspectorVisitController::class, 'show']);
    Route::get('/visits/{visit}/report', [InspectorVisitController::class, 'report']);
    Route::post('/visits/{visit}/report', [InspectorVisitController::class, 'storeReport']);

    // Inspector visit updates and report evidence.
    Route::patch('/visits/{visit}', [InspectorVisitController::class, 'updateStatus']);
    Route::patch('/visits/{visit}/tasks/{task}', [InspectorTaskController::class, 'update']);
    Route::get('/violation-types', [InspectorReportController::class, 'violationTypes']);
    Route::put('/visits/{visit}/report/violations', [InspectorReportController::class, 'syncViolations']);
    Route::post('/visits/{visit}/report/photos', [InspectorReportController::class, 'addPhoto']);
    Route::post('/visits/{visit}/report/documents', [InspectorReportController::class, 'addDocument']);
    Route::get('/visits/{visit}/report/photos/{report_photo}/file', [InspectorReportController::class, 'photoFile']);
    Route::get('/visits/{visit}/report/documents/{report_document}/file', [InspectorReportController::class, 'documentFile']);
});

