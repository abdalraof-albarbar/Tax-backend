<?php

use App\Http\Controllers\InspectorVisitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginInspector'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/abdo', function ($request) {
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
});

