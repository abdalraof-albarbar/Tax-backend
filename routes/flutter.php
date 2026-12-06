<?php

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
});

